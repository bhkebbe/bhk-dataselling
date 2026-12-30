<?php

namespace App\Services\Data;

use App\Models\DataVoucher;
use App\Models\DataVoucherPlan;
use App\Models\DataVoucherProduct;
use App\Models\DataVoucherStockBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DataVoucherInternalGenerationService
{
    private const MAX_QUANTITY = 1000;
    private const SERIAL_LENGTH = 12;
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function __construct(
        private readonly DataVoucherPinService $pinService,
        private readonly DataVoucherAuditService $auditService,
    ) {}

    public function generate(
        int $productId,
        int $quantity,
        int $adminId
    ): DataVoucherStockBatch {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new RuntimeException(
                'Voucher quantity must be between 1 and 1,000 per batch.'
            );
        }

        if ($adminId < 1) {
            throw new RuntimeException('A valid administrator is required.');
        }

        return DB::transaction(function () use (
            $productId,
            $quantity,
            $adminId
        ): DataVoucherStockBatch {
            $product = DataVoucherProduct::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product || ! $product->is_active) {
                throw new RuntimeException(
                    'The selected voucher product does not exist or is inactive.'
                );
            }

            $plan = DataVoucherPlan::query()
                ->whereKey($product->plan_id)
                ->lockForUpdate()
                ->first();

            if (! $plan || ! $plan->is_active) {
                throw new RuntimeException(
                    'The selected voucher plan does not exist or is inactive.'
                );
            }

            if (
                mb_strtolower(trim((string) $product->network))
                !== mb_strtolower(trim((string) $plan->network))
            ) {
                throw new RuntimeException(
                    'The product network does not match its catalogue plan.'
                );
            }

            $batchReference = 'SSAH-' . now()->format('YmdHis')
                . '-' . Str::upper(Str::random(10));

            $batch = DataVoucherStockBatch::query()->create([
                'supplier_id' => null,
                'product_id' => $product->id,
                'batch_reference' => $batchReference,
                'supplier_batch_reference' => null,
                'source_format' => 'internal',
                'original_filename' => null,
                'unit_cost' => '0.00',
                'currency' => $product->currency ?: 'NGN',
                'quantity_received' => $quantity,
                'quantity_imported' => $quantity,
                'quantity_rejected' => 0,
                'status' => 'received',
                'notes' => 'Internally generated BHK DataSelling redemption voucher stock.',
                'metadata' => [
                    'source' => 'ss_ahmad_internal_generation',
                    'product_id' => $product->id,
                    'plan_id' => $plan->id,
                    'network' => $product->network,
                    'plan_name' => $product->plan_name,
                    'selling_price' => $product->selling_price,
                    'generated_quantity' => $quantity,
                ],
                'received_by' => $adminId,
                'received_at' => now(),
            ]);

            $pinHashes = [];
            $serialHashes = [];

            for ($index = 0; $index < $quantity; $index++) {
                [$pin, $pinHash] = $this->uniqueValue(
                    fn () => $this->randomPin(),
                    fn (string $value) => $this->pinService->hash($value),
                    $pinHashes,
                    'pin_hash'
                );

                [$serial, $serialHash] = $this->uniqueValue(
                    fn () => $this->randomCode(self::SERIAL_LENGTH),
                    fn (string $value) => $this->pinService->hashSerial($value),
                    $serialHashes,
                    'serial_hash'
                );

                DataVoucher::query()->create([
                    'batch_id' => $batch->id,
                    'product_id' => $product->id,
                    'pin_encrypted' => $pin,
                    'pin_hash' => $pinHash,
                    'serial_encrypted' => $serial,
                    'serial_hash' => $serialHash,
                    'status' => 'in_stock',
                ]);
            }

            $this->auditService->record(
                'data_voucher.internal_stock_generated',
                $batch,
                null,
                [
                    'batch_reference' => $batch->batch_reference,
                    'source' => 'internal',
                    'product_id' => $product->id,
                    'plan_id' => $plan->id,
                    'network' => $product->network,
                    'plan_name' => $product->plan_name,
                    'quantity_generated' => $quantity,
                    'unit_cost' => '0.00',
                    'currency' => $batch->currency,
                    'generated_by' => $adminId,
                ],
                $adminId,
                $batch->batch_reference
            );

            return $batch->fresh(['product', 'receiver']);
        }, 3);
    }

    private function uniqueValue(
        callable $valueFactory,
        callable $hashFactory,
        array &$createdHashes,
        string $column
    ): array {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $value = $valueFactory();
            $hash = $hashFactory($value);

            if (isset($createdHashes[$hash])) {
                continue;
            }

            if (DataVoucher::query()->where($column, $hash)->exists()) {
                continue;
            }

            $createdHashes[$hash] = true;

            return [$value, $hash];
        }

        throw new RuntimeException(
            'Unable to generate a unique voucher value. Please try again.'
        );
    }

    /**
     * Generate a cryptographically secure 16-digit numeric voucher PIN.
     * String handling preserves leading zeroes.
     */
    private function randomPin(): string
    {
        $pin = '';

        for ($index = 0; $index < 16; $index++) {
            $pin .= (string) random_int(0, 9);
        }

        return $pin;
    }

    /**
     * Generate the existing alphanumeric serial number format.
     */
    private function randomCode(int $length): string
    {
        $maximumIndex = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($index = 0; $index < $length; $index++) {
            $code .= self::ALPHABET[random_int(0, $maximumIndex)];
        }

        return $code;
    }
}
