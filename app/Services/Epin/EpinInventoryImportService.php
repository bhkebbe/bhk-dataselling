<?php

namespace App\Services\Epin;

use App\Models\EpinImportError;
use App\Models\EpinInventory;
use App\Models\EpinInventoryBatch;
use App\Models\EpinInventoryMovement;
use App\Models\EpinProduct;
use App\Models\EpinSupplierProductMapping;
use App\Models\EpinSupplierPurchase;
use App\Services\Data\DataVoucherAuditService;
use App\Services\Data\DataVoucherImportFileParser;
use Generator;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class EpinInventoryImportService
{
    public function __construct(
        private DataVoucherImportFileParser $parser,
        private EpinPinSecurityService $security,
        private DataVoucherAuditService $audit,
    ) {}

    public function import(
        UploadedFile $file,
        int $productId,
        int $actorId,
        ?string $notes = null
    ): EpinInventoryBatch {
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            throw new RuntimeException('Only CSV, TXT and XLSX files are supported.');
        }

        return DB::transaction(function () use (
            $file, $extension, $productId, $actorId, $notes
        ) {
            $product = EpinProduct::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            if (!$product->isActive()) {
                throw new RuntimeException('The selected E-PIN product is inactive.');
            }

            $filename = mb_substr(
                basename($file->getClientOriginalName()),
                0,
                255
            );

            $batch = EpinInventoryBatch::create([
                'epin_product_id' => $product->id,
                'batch_reference' => 'EPIN-' . now()->format('YmdHis')
                    . '-' . strtoupper(Str::random(6)),
                'source_format' => $extension,
                'original_filename' => $filename,
                'quantity_received' => 0,
                'quantity_imported' => 0,
                'quantity_rejected' => 0,
                'status' => 'processing',
                'notes' => $notes,
                'created_by' => $actorId,
            ]);

            $imported = 0;
            $rejected = 0;
            $received = 0;
            $seen = [];

            // Consume the parser generator in small chunks. PIN plaintext
            // is retained only for the current chunk, not the whole file.
            foreach ($this->chunks($this->parser->parse($file), 250) as $chunk) {
                $prepared = [];
                $fingerprints = [];

                foreach ($chunk as $row) {
                    $received++;
                    $rowNumber = (int) ($row['row_number'] ?? $received);
                    $errorCode = $row['error_code'] ?? null;

                    if ($errorCode !== null) {
                        $prepared[] = [
                            'row_number' => $rowNumber,
                            'error_code' => $errorCode,
                            'fingerprint' => null,
                        ];
                        continue;
                    }

                    try {
                        $pin = $this->security->normalize(
                            (string) ($row['pin'] ?? '')
                        );
                        $fingerprint = $this->security->fingerprint($pin);

                        $prepared[] = [
                            'row_number' => $rowNumber,
                            'pin' => $pin,
                            'fingerprint' => $fingerprint,
                        ];

                        $fingerprints[] = $fingerprint;
                    } catch (RuntimeException) {
                        $prepared[] = [
                            'row_number' => $rowNumber,
                            'error_code' => 'invalid_pin',
                            'fingerprint' => null,
                        ];
                    }
                }

                $existing = [];

                if ($fingerprints !== []) {
                    $existing = EpinInventory::query()
                        ->whereIn(
                            'pin_fingerprint',
                            array_values(array_unique($fingerprints))
                        )
                        ->pluck('pin_fingerprint')
                        ->flip()
                        ->all();
                }

                foreach ($prepared as $item) {
                    $rowNumber = $item['row_number'];
                    $fingerprint = $item['fingerprint'];

                    if (isset($item['error_code'])) {
                        $this->recordError(
                            $batch,
                            $rowNumber,
                            $item['error_code']
                        );
                        $rejected++;
                        continue;
                    }

                    if (
                        isset($seen[$fingerprint])
                        || isset($existing[$fingerprint])
                    ) {
                        $this->recordError($batch, $rowNumber, 'duplicate_pin');
                        $rejected++;
                        continue;
                    }

                    // Also protects duplicate rows later in this import.
                    $seen[$fingerprint] = true;

                    try {
                        $inventory = EpinInventory::create([
                            'epin_product_id' => $product->id,
                            'pin' => $item['pin'],
                            'pin_fingerprint' => $fingerprint,
                            'status' => 'available',
                            'batch_id' => $batch->id,
                            'created_by' => $actorId,
                            'updated_by' => $actorId,
                        ]);
                    } catch (QueryException $exception) {
                        // MySQL duplicate-key error. The unique fingerprint
                        // index remains the final protection against races.
                        $isDuplicateKey = ($exception->errorInfo[0] ?? null) === '23000'
                            && (int) ($exception->errorInfo[1] ?? 0) === 1062;

                        if (!$isDuplicateKey) {
                            throw $exception;
                        }

                        $this->recordError($batch, $rowNumber, 'duplicate_pin');
                        $rejected++;
                        continue;
                    }

                    EpinInventoryMovement::create([
                        'inventory_id' => $inventory->id,
                        'batch_id' => $batch->id,
                        'actor_id' => $actorId,
                        'movement_type' => 'imported',
                        'previous_status' => null,
                        'new_status' => 'available',
                        'metadata' => [
                            'source_format' => $extension,
                            'row_number' => $rowNumber,
                        ],
                    ]);

                    $imported++;
                }
            }

            if ($received === 0) {
                throw new RuntimeException(
                    'The import file contains no usable data rows.'
                );
            }

            $batch->update([
                'quantity_received' => $received,
                'quantity_imported' => $imported,
                'quantity_rejected' => $rejected,
                'status' => $rejected === 0
                    ? 'completed'
                    : ($imported > 0 ? 'partial' : 'failed'),
            ]);

            $this->audit->record(
                'epin.inventory_imported',
                $batch,
                null,
                [
                    'epin_product_id' => $product->id,
                    'source_format' => $extension,
                    'quantity_received' => $received,
                    'quantity_imported' => $imported,
                    'quantity_rejected' => $rejected,
                    'status' => $batch->status,
                ],
                $actorId,
                $batch->batch_reference
            );

            return $batch->fresh(['product', 'creator']);
        }, 3);
    }

    /**
     * Import PINs from a verified supplier delivery.
     *
     * The caller must only invoke this after the supplier adapter has
     * independently verified delivery. Raw provider responses and serial
     * numbers are deliberately excluded from persistent records.
     */
    public function importSupplierDelivery(
        EpinSupplierPurchase $purchase,
        array $providerResult,
        int $actorId
    ): EpinInventoryBatch {
        if (!$purchase->exists || !$purchase->getKey()) {
            throw new RuntimeException('A persisted supplier purchase is required.');
        }

        if (($providerResult['outcome'] ?? null) !== 'delivered') {
            throw new RuntimeException('Supplier delivery has not been verified.');
        }

        if (
            !isset($providerResult['request_id'])
            || !is_string($providerResult['request_id'])
            || !hash_equals(
                (string) $purchase->request_id,
                $providerResult['request_id']
            )
        ) {
            throw new RuntimeException('Supplier request ID verification failed.');
        }

        $pins = $providerResult['pins'] ?? null;

        if (!is_array($pins) || $pins === []) {
            throw new RuntimeException('The supplier delivery contains no PINs.');
        }

        return DB::transaction(function () use (
            $purchase,
            $providerResult,
            $pins,
            $actorId
        ): EpinInventoryBatch {
            $lockedPurchase = EpinSupplierPurchase::query()
                ->lockForUpdate()
                ->findOrFail($purchase->getKey());

            if ($lockedPurchase->status !== EpinSupplierPurchase::STATUS_PROCESSING) {
                throw new RuntimeException(
                    'The supplier purchase is not in the required processing state.'
                );
            }

            if ($lockedPurchase->inventoryBatch()->exists()) {
                throw new RuntimeException(
                    'Inventory has already been imported for this supplier purchase.'
                );
            }

            $mapping = EpinSupplierProductMapping::query()
                ->lockForUpdate()
                ->findOrFail($lockedPurchase->mapping_id);

            if (
                (int) $mapping->epin_product_id !== (int) $lockedPurchase->epin_product_id
                || (int) $mapping->provider_id !== (int) $lockedPurchase->provider_id
            ) {
                throw new RuntimeException(
                    'The supplier mapping does not match the purchase.'
                );
            }

            $product = EpinProduct::query()
                ->lockForUpdate()
                ->findOrFail($lockedPurchase->epin_product_id);

            if (!$product->isActive()) {
                throw new RuntimeException(
                    'The E-PIN product is inactive. Supplier stock was not imported.'
                );
            }

            $requested = (int) $lockedPurchase->quantity_requested;
            $reportedRequested = filter_var(
                $providerResult['quantity_requested'] ?? null,
                FILTER_VALIDATE_INT
            );
            $reportedReceived = filter_var(
                $providerResult['quantity_received'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $requested < 1
                || $reportedRequested !== $requested
                || $reportedReceived !== $requested
                || count($pins) !== $requested
            ) {
                throw new RuntimeException(
                    'Supplier delivery quantity does not match the requested quantity.'
                );
            }

            $prepared = [];
            $seen = [];

            foreach ($pins as $item) {
                if (
                    !is_array($item)
                    || !isset($item['pin'], $item['serial'])
                    || !is_string($item['pin'])
                    || !is_string($item['serial'])
                    || trim($item['serial']) === ''
                ) {
                    throw new RuntimeException(
                        'Supplier delivery contains an invalid PIN/serial entry.'
                    );
                }

                $pin = $this->security->normalize($item['pin']);
                $fingerprint = $this->security->fingerprint($pin);

                if (isset($seen[$fingerprint])) {
                    throw new RuntimeException(
                        'Supplier delivery contains duplicate PINs.'
                    );
                }

                $seen[$fingerprint] = true;

                $prepared[] = [
                    'pin' => $pin,
                    'fingerprint' => $fingerprint,
                ];
            }

            $fingerprints = array_column($prepared, 'fingerprint');

            $existing = EpinInventory::query()
                ->whereIn('pin_fingerprint', $fingerprints)
                ->exists();

            if ($existing) {
                throw new RuntimeException(
                    'At least one supplier PIN already exists in inventory.'
                );
            }

            $batch = EpinInventoryBatch::create([
                'epin_product_id' => $product->id,
                'supplier_purchase_id' => $lockedPurchase->id,
                'batch_reference' => 'EPIN-SUP-'
                    . now()->format('YmdHis')
                    . '-' . strtoupper(Str::random(6)),
                'source_format' => 'supplier',
                'original_filename' => null,
                'quantity_received' => $requested,
                'quantity_imported' => 0,
                'quantity_rejected' => 0,
                'status' => 'processing',
                'notes' => 'Supplier purchase ' . $lockedPurchase->reference,
                'created_by' => $actorId,
            ]);

            foreach ($prepared as $index => $item) {
                try {
                    $inventory = EpinInventory::create([
                        'epin_product_id' => $product->id,
                        'pin' => $item['pin'],
                        'pin_fingerprint' => $item['fingerprint'],
                        'status' => 'available',
                        'batch_id' => $batch->id,
                        'created_by' => $actorId,
                        'updated_by' => $actorId,
                    ]);
                } catch (QueryException $exception) {
                    $isDuplicateKey = ($exception->errorInfo[0] ?? null) === '23000'
                        && (int) ($exception->errorInfo[1] ?? 0) === 1062;

                    if ($isDuplicateKey) {
                        throw new RuntimeException(
                            'A supplier PIN conflicts with existing inventory. '
                            . 'The complete import was rolled back.',
                            0,
                            $exception
                        );
                    }

                    throw $exception;
                }

                EpinInventoryMovement::create([
                    'inventory_id' => $inventory->id,
                    'batch_id' => $batch->id,
                    'actor_id' => $actorId,
                    'movement_type' => 'imported',
                    'previous_status' => null,
                    'new_status' => 'available',
                    'metadata' => [
                        'source_format' => 'supplier',
                        'supplier_purchase_id' => $lockedPurchase->id,
                        'row_number' => $index + 1,
                    ],
                ]);
            }

            $batch->update([
                'quantity_imported' => $requested,
                'status' => 'completed',
            ]);

            $lockedPurchase->provider_reference =
                $providerResult['provider_reference'] ?? null;

            $lockedPurchase->quantity_received = $requested;
            $lockedPurchase->status = EpinSupplierPurchase::STATUS_SUCCESSFUL;
            $lockedPurchase->provider_response = [
                'provider' => in_array(
                    $providerResult['provider'] ?? null,
                    ['accessvtu', 'vtpass'],
                    true
                ) ? $providerResult['provider'] : 'unknown',
                'provider_status' => isset($providerResult['provider_status'])
                    && is_string($providerResult['provider_status'])
                    ? mb_substr($providerResult['provider_status'], 0, 40)
                    : null,
                'http_status' => isset($providerResult['http_status'])
                    && is_numeric($providerResult['http_status'])
                    ? (int) $providerResult['http_status']
                    : null,
            ];
            $lockedPurchase->failure_reason = null;
            $lockedPurchase->completed_at = now();
            $lockedPurchase->save();

            $this->audit->record(
                'epin.supplier_inventory_received',
                $batch,
                null,
                [
                    'epin_product_id' => $product->id,
                    'supplier_purchase_id' => $lockedPurchase->id,
                    'quantity_received' => $requested,
                    'quantity_imported' => $requested,
                    'status' => 'completed',
                ],
                $actorId,
                $batch->batch_reference
            );

            return $batch->fresh([
                'product',
                'creator',
                'supplierPurchase',
            ]);
        }, 3);
    }

    /**
     * Yield bounded chunks without materializing the complete import file.
     *
     * @return Generator<int, array>
     */
    private function chunks(iterable $rows, int $size): Generator
    {
        $chunk = [];

        foreach ($rows as $row) {
            $chunk[] = $row;

            if (count($chunk) >= $size) {
                yield $chunk;
                $chunk = [];
            }
        }

        if ($chunk !== []) {
            yield $chunk;
        }
    }

    private function recordError(
        EpinInventoryBatch $batch,
        int $rowNumber,
        string $errorCode
    ): void {
        $messages = [
            'empty_pin' => 'The row does not contain a PIN.',
            'pin_too_long' => 'The PIN exceeds the permitted length.',
            'invalid_pin' => 'The PIN value is invalid.',
            'serial_too_long' => 'The row contains an invalid optional serial value.',
            'too_many_fields' => 'The text row contains more than two fields.',
            'invalid_excel_cell' => 'The Excel PIN cell must contain plain text.',
            'duplicate_pin' => 'This PIN already exists in the inventory or this import.',
        ];

        EpinImportError::create([
            'batch_id' => $batch->id,
            'row_number' => $rowNumber,
            'error_code' => $errorCode,
            'message' => $messages[$errorCode] ?? 'The row contains invalid data.',
        ]);
    }
}
