<?php

namespace App\Services\Data;

use App\Models\DataVoucher;
use App\Models\DataVoucherProduct;
use App\Models\DataVoucherPlan;
use App\Models\DataVoucherStockBatch;
use App\Models\DataVoucherPrintJob;
use App\Models\DataVoucherPrintTemplate;
use App\Models\DataVoucherSupplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class DataVoucherPrintService
{
    public function __construct(
        private readonly DataVoucherAuditService $audit
    ) {}

    public function createJobFromStock(
        int $supplierId,
        int $productId,
        int $quantity,
        string $printType,
        ?string $reason,
        int $adminId
    ): DataVoucherPrintJob {
        if ($supplierId < 1 || $productId < 1 || $quantity < 1) {
            throw ValidationException::withMessages([
                'quantity' => 'Choose a valid supplier, bundle and quantity.',
            ]);
        }

        if (!in_array($printType, ['initial', 'reprint'], true)) {
            throw ValidationException::withMessages([
                'print_type' => 'The selected print type is invalid.',
            ]);
        }

        $reason = trim((string) $reason);

        if ($printType === 'reprint' && mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'A reprint reason of at least 10 characters is required.',
            ]);
        }

        if (mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => 'The print reason cannot exceed 1,000 characters.',
            ]);
        }

        return DB::transaction(function () use (
            $supplierId,
            $productId,
            $quantity,
            $printType,
            $reason,
            $adminId
        ) {
            $supplier = DataVoucherSupplier::query()
                ->whereKey($supplierId)
                ->lockForUpdate()
                ->first();

            if (!$supplier || !$supplier->is_active) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'The selected supplier does not exist or is inactive.',
                ]);
            }

            $product = DataVoucherProduct::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (!$product || !$product->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'The selected data bundle does not exist or is inactive.',
                ]);
            }

            $query = DataVoucher::query()
                ->where('product_id', $product->id)
                ->whereHas('batch', function ($batchQuery) use ($supplier) {
                    $batchQuery->where('supplier_id', $supplier->id);
                })
                ->orderBy('id')
                ->limit($quantity)
                ->lockForUpdate();

            if ($printType === 'initial') {
                $query->where('status', 'in_stock')
                    ->whereDoesntHave('printJobItems');
            } else {
                $query->whereIn('status', ['in_stock', 'reserved', 'sold'])
                    ->whereHas('printJobItems');
            }

            $voucherIds = $query->pluck('id')->all();

            if (count($voucherIds) !== $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'Only %d voucher(s) are available for this supplier, bundle and print type.',
                        count($voucherIds)
                    ),
                ]);
            }

            return $this->createJob(
                $voucherIds,
                $printType,
                $reason,
                $adminId,
                [
                    'supplier_id' => $supplier->id,
                    'supplier_name' => $supplier->name,
                    'product_id' => $product->id,
                    'network' => $product->network,
                    'plan_name' => $product->plan_name,
                    'validity' => $product->validity,
                ]
            );
        }, 3);
    }

    public function createJobFromInternalStock(
        int $batchId,
        int $productId,
        int $quantity,
        string $printType,
        ?string $sellingPrice,
        ?string $reason,
        int $adminId
    ): DataVoucherPrintJob {
        if ($batchId < 1 || $productId < 1 || $quantity < 1 || $quantity > 1000) {
            throw ValidationException::withMessages([
                'quantity' => 'Choose a valid internal batch, bundle and quantity between 1 and 1,000.',
            ]);
        }

        if (! in_array($printType, ['initial', 'reprint'], true)) {
            throw ValidationException::withMessages([
                'print_type' => 'The selected print type is invalid.',
            ]);
        }

        if ($printType === 'initial' && (! is_numeric($sellingPrice) || (float) $sellingPrice <= 0)) {
            throw ValidationException::withMessages([
                'selling_price' => 'Enter a selling price greater than zero for the initial print.',
            ]);
        }

        if ($printType === 'reprint') {
            $sellingPrice = null;
        }

        $reason = trim((string) $reason);

        if ($printType === 'reprint' && mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'A reprint reason of at least 10 characters is required.',
            ]);
        }

        if (mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => 'The print reason cannot exceed 1,000 characters.',
            ]);
        }

        return DB::transaction(function () use (
            $batchId,
            $productId,
            $quantity,
            $printType,
            $sellingPrice,
            $reason,
            $adminId
        ) {
            $batch = DataVoucherStockBatch::query()
                ->whereKey($batchId)
                ->whereNull('supplier_id')
                ->where('source_format', 'internal')
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (! $batch) {
                throw ValidationException::withMessages([
                    'batch_id' => 'The selected internal voucher batch does not exist or is invalid.',
                ]);
            }

            $product = DataVoucherProduct::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product || ! $product->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'The selected data bundle does not exist or is inactive.',
                ]);
            }

            $plan = DataVoucherPlan::query()
                ->whereKey($product->plan_id)
                ->lockForUpdate()
                ->first();

            if (! $plan || ! $plan->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'The product catalogue plan does not exist or is inactive.',
                ]);
            }

            $query = DataVoucher::query()
                ->where('batch_id', $batch->id)
                ->where('product_id', $product->id)
                ->orderBy('id')
                ->limit($quantity)
                ->lockForUpdate();

            if ($printType === 'initial') {
                $query->where('status', 'in_stock')
                    ->whereDoesntHave('printJobItems');
            } else {
                $query->whereIn('status', ['in_stock', 'reserved', 'sold'])
                    ->whereHas('printJobItems');
            }

            $voucherIds = $query->pluck('id')->all();

            if (count($voucherIds) !== $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'Only %d voucher(s) are available in this internal batch for the selected print type.',
                        count($voucherIds)
                    ),
                ]);
            }

            return $this->createJob(
                $voucherIds,
                $printType,
                $reason,
                $adminId,
                [
                    'source_type' => 'internal',
                    'batch_id' => $batch->id,
                    'batch_reference' => $batch->batch_reference,
                    'supplier_id' => null,
                    'supplier_name' => null,
                    'product_id' => $product->id,
                    'network' => $product->network,
                    'plan_name' => $product->plan_name,
                    'validity' => $product->validity,
                    'selling_price' => $sellingPrice,
                    'currency' => $product->currency ?: $batch->currency,
                ]
            );
        }, 3);
    }
    private function createJob(
        array $voucherIds,
        string $printType,
        ?string $reason,
        int $adminId,
        array $selection
    ): DataVoucherPrintJob {
        $voucherIds = array_values(array_unique(array_map('intval', $voucherIds)));

        if (
            count($voucherIds) < 1 ||
            in_array(0, $voucherIds, true)
        ) {
            throw ValidationException::withMessages([
                'voucher_ids' => 'Select at least one valid voucher.',
            ]);
        }

        $reason = trim((string) $reason);

        return DB::transaction(function () use (
            $voucherIds,
            $printType,
            $reason,
            $adminId,
            $selection
        ) {
            $vouchers = DataVoucher::query()
                ->whereIn('id', $voucherIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($vouchers->count() !== count($voucherIds)) {
                throw ValidationException::withMessages([
                    'voucher_ids' => 'One or more selected vouchers do not exist.',
                ]);
            }

            foreach ($vouchers as $voucher) {
                if ($printType === 'initial') {
                    if ($voucher->status !== 'in_stock') {
                        throw ValidationException::withMessages([
                            'voucher_ids' => "Voucher #{$voucher->id} is not available for initial printing.",
                        ]);
                    }

                    if ($voucher->printJobItems()->exists()) {
                        throw ValidationException::withMessages([
                            'voucher_ids' => "Voucher #{$voucher->id} has already been printed. Use the reprint option.",
                        ]);
                    }
                } else {
                    if (!in_array($voucher->status, ['in_stock', 'reserved', 'sold'], true)) {
                        throw ValidationException::withMessages([
                            'voucher_ids' => "Voucher #{$voucher->id} is not eligible for reprinting.",
                        ]);
                    }

                    if (!$voucher->printJobItems()->exists()) {
                        throw ValidationException::withMessages([
                            'voucher_ids' => "Voucher #{$voucher->id} has no previous print record.",
                        ]);
                    }
                }
            }

            $template = null;

            if ($printType === 'initial') {
                $template = DataVoucherPrintTemplate::query()
                    ->where('is_active', true)
                    ->where('is_default', true)
                    ->lockForUpdate()
                    ->first();
            }

            $templateSnapshot = $template ? [
                'id' => $template->id,
                'name' => $template->name,
                'paper_size' => $template->paper_size,
                'template_content' => $template->template_content,
                'layout_settings' => $template->layout_settings ?? [],
            ] : null;

            $voucherTemplateSnapshots = [];
            $voucherSellingPrices = [];

            foreach ($vouchers as $voucher) {
                if ($printType === 'initial') {
                    $originalSnapshot = $templateSnapshot;
                    $originalSellingPrice = $selection['selling_price'] ?? $voucher->selling_price;
                } else {
                    $originalPrintItem = $voucher->printJobItems()
                        ->whereHas('printJob', function ($query) {
                            $query->where('print_type', 'initial');
                        })
                        ->with('printJob')
                        ->orderBy('created_at')
                        ->orderBy('id')
                        ->first();

                    $originalJob = $originalPrintItem?->printJob;

                    if (!$originalJob) {
                        throw ValidationException::withMessages([
                            'voucher_ids' => "Voucher #{$voucher->id} has no identifiable original print job.",
                        ]);
                    }

                    $originalMetadata = $originalJob->metadata ?? [];
                    $originalSnapshot = data_get($originalMetadata, 'template_snapshot');

                    if (
                        !is_array($originalSnapshot)
                        || !isset($originalSnapshot['layout_settings'])
                        || !is_array($originalSnapshot['layout_settings'])
                    ) {
                        throw ValidationException::withMessages([
                            'voucher_ids' => "Voucher #{$voucher->id} has missing or invalid original template history. Reprinting is blocked.",
                        ]);
                    }

                    $originalSellingPrice = data_get($originalMetadata, 'selling_price')
                        ?? $voucher->selling_price;
                }

                $voucherTemplateSnapshots[(string) $voucher->id] = $originalSnapshot;
                $voucherSellingPrices[(string) $voucher->id] = $originalSellingPrice;
            }

            $jobTemplateSnapshot = $templateSnapshot;

            if ($printType === 'reprint' && $voucherTemplateSnapshots !== []) {
                $jobTemplateSnapshot = reset($voucherTemplateSnapshots);
            }

            $job = DataVoucherPrintJob::query()->create([
                'reference' => 'DVPR-' . Str::upper((string) Str::uuid()),
                'template_id' => $template?->id,
                'print_type' => $printType,
                'reason' => $reason !== '' ? $reason : null,
                'status' => 'generated',
                'copies' => 1,
                'generated_by' => $adminId,
                'generated_at' => now(),
                'metadata' => [
                    'voucher_count' => $vouchers->count(),
                    'supplier_id' => $selection['supplier_id'] ?? null,
                    'supplier_name' => $selection['supplier_name'] ?? null,
                    'product_id' => $selection['product_id'],
                    'network' => $selection['network'],
                    'plan_name' => $selection['plan_name'],
                    'validity' => $selection['validity'],
                    'source_type' => $selection['source_type'] ?? 'supplier',
                    'batch_id' => $selection['batch_id'] ?? null,
                    'batch_reference' => $selection['batch_reference'] ?? null,
                    'selling_price' => $selection['selling_price'] ?? null,
                    'currency' => $selection['currency'] ?? null,
                    'template_snapshot' => $jobTemplateSnapshot,
                    'voucher_template_snapshots' => $voucherTemplateSnapshots,
                    'voucher_selling_prices' => $voucherSellingPrices,
                ],
            ]);

            foreach ($vouchers as $voucher) {
                $job->items()->create([
                    'voucher_id' => $voucher->id,
                    'copies' => 1,
                ]);

                // Printing is not a sale and does not change stock status.
                $voucherUpdates = ['last_print_requested_at' => now()];

                if (($selection['source_type'] ?? null) === 'internal' && $printType === 'initial') {
                    $voucherUpdates['selling_price'] = $selection['selling_price'];
                }

                $voucher->forceFill($voucherUpdates)->save();
            }

            $this->audit->record(
                $printType === 'initial'
                    ? 'data_voucher.initial_print_generated'
                    : 'data_voucher.reprint_generated',
                $job,
                null,
                [
                    'print_reference' => $job->reference,
                    'print_type' => $printType,
                    'voucher_count' => $vouchers->count(),
                    'voucher_ids' => $vouchers->pluck('id')->all(),
                    'supplier_id' => $selection['supplier_id'] ?? null,
                    'supplier_name' => $selection['supplier_name'] ?? null,
                    'product_id' => $selection['product_id'],
                    'network' => $selection['network'],
                    'plan_name' => $selection['plan_name'],
                    'source_type' => $selection['source_type'] ?? 'supplier',
                    'batch_reference' => $selection['batch_reference'] ?? null,
                    'template_id' => $jobTemplateSnapshot['id'] ?? null,
                    'template_name' => $jobTemplateSnapshot['name'] ?? null,
                    'reason' => $reason !== '' ? $reason : null,
                    'stock_status_changed' => false,
                ],
                $adminId,
                $job->reference
            );

            return $job;
        }, 3);
    }
}
