<?php

namespace App\Services\Data;

use App\Models\DataVoucher;
use App\Models\DataVoucherImportError;
use App\Models\DataVoucherProduct;
use App\Models\DataVoucherStockBatch;
use App\Models\DataVoucherSupplier;
use App\Models\DataVoucherSupplierPlanCode;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DataVoucherStockImportService
{
    public function __construct(
        private readonly DataVoucherImportFileParser $parser,
        private readonly DataVoucherPinService $pinService,
        private readonly DataVoucherAuditService $auditService,
        private readonly FinancialEventProcessor $financialEvents,
        private readonly JournalPostingService $journalPosting
    ) {
    }

    public function import(
        UploadedFile $file,
        int $supplierId,
        int $productId,
        string $unitCost,
        ?string $supplierBatchReference,
        ?string $notes,
        int $receivedBy
    ): DataVoucherStockBatch {
        $unitCostCents = $this->toMinorUnits($unitCost);
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            throw new RuntimeException('Only CSV, TXT and XLSX import files are supported.');
        }

        $originalFilename = basename((string) $file->getClientOriginalName());
        $originalFilename = mb_substr($originalFilename, 0, 255);

        return DB::transaction(function () use (
            $file,
            $supplierId,
            $productId,
            $unitCostCents,
            $extension,
            $originalFilename,
            $supplierBatchReference,
            $notes,
            $receivedBy
        ): DataVoucherStockBatch {
            $supplier = DataVoucherSupplier::query()
                ->lockForUpdate()
                ->findOrFail($supplierId);

            $product = DataVoucherProduct::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            if (!$supplier->is_active) {
                throw new RuntimeException('The selected voucher supplier is inactive.');
            }

            if (!$product->is_active) {
                throw new RuntimeException('The selected voucher product is inactive.');
            }

            if (!$product->plan_id) {
                throw new RuntimeException('The selected voucher product is not linked to a catalogue plan.');
            }

            $supplierPlanCode = DataVoucherSupplierPlanCode::query()
                ->where('supplier_id', $supplier->id)
                ->where('plan_id', $product->plan_id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$supplierPlanCode) {
                throw new RuntimeException(
                    'This voucher plan is not mapped to the selected supplier. Configure an active supplier plan code before importing stock.'
                );
            }

            $batch = DataVoucherStockBatch::create([
                'supplier_id' => $supplier->id,
                'product_id' => $product->id,
                'batch_reference' => 'DVSB-' . Str::uuid()->toString(),
                'supplier_batch_reference' => $supplierBatchReference,
                'source_format' => $extension,
                'original_filename' => $originalFilename,
                'unit_cost' => $this->formatMinorUnits($unitCostCents),
                'currency' => 'NGN',
                'quantity_received' => 0,
                'quantity_imported' => 0,
                'quantity_rejected' => 0,
                'status' => 'received',
                'notes' => $notes,
                'metadata' => ['import_method' => 'manual'],
                'received_by' => $receivedBy,
                'received_at' => now(),
            ]);

            $received = 0;
            $imported = 0;
            $rejected = 0;
            $seenPins = [];
            $seenSerials = [];

            foreach ($this->parser->parse($file) as $row) {
                $received++;
                $rowNumber = (int) ($row['row_number'] ?? $received);
                $errorCode = $row['error_code'] ?? null;

                if ($errorCode !== null) {
                    $this->recordRowError(
                        $batch,
                        $rowNumber,
                        (string) $errorCode,
                        $this->safeErrorMessage((string) $errorCode),
                        $extension
                    );
                    $rejected++;
                    continue;
                }

                $pin = $this->pinService->normalize((string) ($row['pin'] ?? ''));
                $serial = isset($row['serial']) && trim((string) $row['serial']) !== ''
                    ? $this->pinService->normalize((string) $row['serial'])
                    : null;

                $pinHash = $this->pinService->hash($pin);
                $serialHash = $serial !== null
                    ? $this->pinService->hashSerial($serial)
                    : null;

                if (isset($seenPins[$pinHash]) ||
                    DataVoucher::query()->where('pin_hash', $pinHash)->exists()) {
                    $this->recordRowError(
                        $batch,
                        $rowNumber,
                        'duplicate_pin',
                        'This PIN already exists in voucher inventory or this import.',
                        $extension
                    );
                    $rejected++;
                    continue;
                }

                if ($serialHash !== null && (
                    isset($seenSerials[$serialHash]) ||
                    DataVoucher::query()->where('serial_hash', $serialHash)->exists()
                )) {
                    $this->recordRowError(
                        $batch,
                        $rowNumber,
                        'duplicate_serial',
                        'This serial number already exists in voucher inventory or this import.',
                        $extension
                    );
                    $rejected++;
                    continue;
                }

                try {
                    $voucher = new DataVoucher();
                    $voucher->batch_id = $batch->id;
                    $voucher->product_id = $product->id;
                    $voucher->pin_encrypted = $pin;
                    $voucher->pin_hash = $pinHash;
                    $voucher->serial_encrypted = $serial;
                    $voucher->serial_hash = $serialHash;
                    $voucher->status = 'in_stock';
                    $voucher->save();
                } catch (QueryException $exception) {
                    // Unique database indexes remain the final concurrency safeguard.
                    $pinExists = DataVoucher::query()
                        ->where('pin_hash', $pinHash)
                        ->lockForUpdate()
                        ->value('id') !== null;

                    $serialExists = $serialHash !== null &&
                        DataVoucher::query()
                            ->where('serial_hash', $serialHash)
                            ->lockForUpdate()
                            ->value('id') !== null;

                    if (!$pinExists && !$serialExists) {
                        throw $exception;
                    }

                    $code = $pinExists ? 'duplicate_pin' : 'duplicate_serial';
                    $message = $pinExists
                        ? 'This PIN already exists in voucher inventory.'
                        : 'This serial number already exists in voucher inventory.';

                    $this->recordRowError(
                        $batch,
                        $rowNumber,
                        $code,
                        $message,
                        $extension
                    );
                    $rejected++;
                    continue;
                }

                $seenPins[$pinHash] = true;

                if ($serialHash !== null) {
                    $seenSerials[$serialHash] = true;
                }

                $imported++;
            }

            if ($received === 0) {
                throw new RuntimeException('The import file contains no voucher rows.');
            }

            // Keep the total within DECIMAL(15,2) and PHP integer limits
            // before multiplication, preventing integer overflow.
            $maximumTotalCostCents = 999999999999999;

            if (
                $imported > 0
                && $unitCostCents > intdiv($maximumTotalCostCents, $imported)
            ) {
                throw new RuntimeException(
                    'The total stock cost exceeds the supported accounting amount.'
                );
            }

            $totalCostCents = $unitCostCents * $imported;

            $batch->update([
                'quantity_received' => $received,
                'quantity_imported' => $imported,
                'quantity_rejected' => $rejected,
            ]);

            if ($imported > 0 && $totalCostCents > 0) {
                $totalCost = $this->formatMinorUnits($totalCostCents);
                $eventReference = 'DV-STOCK-RECEIPT-' . $batch->id;

                $this->financialEvents->process(
                    'data_voucher.stock_received',
                    $eventReference,
                    DataVoucherStockBatch::class,
                    $batch->id,
                    function () use ($batch, $totalCost, $receivedBy) {
                        return $this->journalPosting->post(
                            [
                                'entry_number' => 'DV-STOCK-' . $batch->id,
                                'reference' => 'DV-STOCK-RECEIPT-' . $batch->id,
                                'event_type' => 'data_voucher_stock_received',
                                'description' => 'Data voucher stock received: ' . $batch->batch_reference,
                                'source_type' => DataVoucherStockBatch::class,
                                'source_id' => $batch->id,
                                'currency' => 'NGN',
                                'transaction_date' => $batch->received_at,
                            ],
                            [
                                [
                                    'account_code' => '1150',
                                    'debit' => $totalCost,
                                    'credit' => 0,
                                ],
                                [
                                    'account_code' => '2150',
                                    'debit' => 0,
                                    'credit' => $totalCost,
                                ],
                            ],
                            $receivedBy
                        );
                    }
                );
            }

            $this->auditService->record(
                'data_voucher.stock_imported',
                $batch,
                null,
                [
                    'batch_reference' => $batch->batch_reference,
                    'supplier_id' => $supplier->id,
                    'product_id' => $product->id,
                    'source_format' => $extension,
                    'quantity_received' => $received,
                    'quantity_imported' => $imported,
                    'quantity_rejected' => $rejected,
                    'unit_cost' => $this->formatMinorUnits($unitCostCents),
                    'total_stock_cost' => $this->formatMinorUnits($totalCostCents),
                ],
                $receivedBy,
                $batch->batch_reference
            );

            return $batch->fresh(['supplier', 'product', 'receiver']);
        }, 3);
    }

    private function recordRowError(
        DataVoucherStockBatch $batch,
        int $rowNumber,
        string $errorCode,
        string $message,
        string $sourceFormat
    ): void {
        DataVoucherImportError::create([
            'batch_id' => $batch->id,
            'row_number' => $rowNumber,
            'error_code' => $errorCode,
            'safe_message' => $message,
            'row_metadata' => ['source_format' => $sourceFormat],
        ]);
    }

    private function safeErrorMessage(string $errorCode): string
    {
        return match ($errorCode) {
            'empty_pin' => 'The row does not contain a voucher PIN.',
            'pin_too_long' => 'The voucher PIN exceeds the permitted length.',
            'serial_too_long' => 'The serial number exceeds the permitted length.',
            'too_many_fields' => 'The text row contains more than two fields.',
            'invalid_excel_cell' => 'The Excel PIN or serial cell must contain plain text, not a formula or numeric value.',
            default => 'The row contains invalid voucher data.',
        };
    }

    private function toMinorUnits(string $amount): int
    {
        $amount = trim($amount);

        if (!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $amount)) {
            throw new RuntimeException('The supplier unit cost must be a valid NGN amount with at most two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $minor = ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        if ($minor < 0) {
            throw new RuntimeException('The supplier unit cost cannot be negative.');
        }

        return $minor;
    }

    private function formatMinorUnits(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad((string) ($amount % 100), 2, '0');
    }
}
