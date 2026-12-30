<?php

namespace App\Services\Data;

use App\Models\DataVoucher;
use App\Models\DataVoucherPayment;
use App\Models\DataVoucherProduct;
use App\Models\DataVoucherSale;
use App\Models\TreasuryBankAccount;
use App\Models\User;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DataVoucherSaleService
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly FinancialEventProcessor $financialEvents,
        private readonly JournalPostingService $journalPosting,
        private readonly DataVoucherAuditService $audit
    ) {
    }

    public function createSale(array $data, int $adminId): DataVoucherSale
    {
        return DB::transaction(function () use ($data, $adminId) {
            $this->releaseExpiredReservations();

            $product = DataVoucherProduct::query()
                ->whereKey($data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$product->is_active) {
                $this->fail('product_id', 'This voucher product is inactive.');
            }

            $quantity = (int) $data['quantity'];

            if ($quantity < 1 || $quantity > 10000) {
                $this->fail('quantity', 'Choose a quantity between 1 and 10,000.');
            }

            $customer = null;

            if (!empty($data['user_id'])) {
                $customer = User::query()
                    ->whereKey($data['user_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($customer->role !== 'customer') {
                    $this->fail('user_id', 'Select a valid BHK customer account.');
                }
            } elseif (
                trim((string) ($data['walk_in_customer_name'] ?? '')) === '' ||
                trim((string) ($data['walk_in_customer_phone'] ?? '')) === ''
            ) {
                $this->fail(
                    'walk_in_customer_name',
                    'Enter the walk-in customer name and phone number.'
                );
            }

            $paymentMethod = $data['payment_method'];

            if (!in_array($paymentMethod, ['cash', 'pos', 'bank_transfer', 'wallet'], true)) {
                $this->fail('payment_method', 'Select a supported payment method.');
            }

            if ($paymentMethod === 'wallet' && !$customer) {
                $this->fail('payment_method', 'Wallet payment requires a registered BHK customer.');
            }

            $bankAccount = null;

            if ($paymentMethod === 'bank_transfer') {
                $bankAccount = TreasuryBankAccount::query()
                    ->whereKey($data['bank_account_id'] ?? null)
                    ->where('is_active', true)
                    ->where('currency', 'NGN')
                    ->lockForUpdate()
                    ->first();

                if (!$bankAccount) {
                    $this->fail('bank_account_id', 'Select an active company bank account.');
                }

                if (trim((string) ($data['transfer_reference'] ?? '')) === '') {
                    $this->fail('transfer_reference', 'Enter the bank transfer reference.');
                }
            }

            $vouchers = DataVoucher::query()
                ->with('batch')
                ->where('product_id', $product->id)
                ->where('status', 'in_stock')
                ->whereHas('batch', function ($query) {
                    $query->where('status', 'received');
                })
                ->orderBy('id')
                ->limit($quantity)
                ->lockForUpdate()
                ->get();

            if ($vouchers->count() !== $quantity) {
                $this->fail(
                    'quantity',
                    'Insufficient available voucher stock. Available: ' . $vouchers->count() . '.'
                );
            }

            $totalAmount = 0;
            $voucherPrices = [];

            foreach ($vouchers as $voucher) {
                $voucherPrice = $this->toMinorUnits(
                    $voucher->selling_price ?? $product->selling_price
                );

                if ($voucherPrice <= 0) {
                    $this->fail(
                        'product_id',
                        'One or more selected vouchers do not have a valid selling price.'
                    );
                }

                if ($voucherPrice > 999999999999999 - $totalAmount) {
                    $this->fail('quantity', 'The sale amount exceeds the supported limit.');
                }

                $voucherPrices[$voucher->id] = $voucherPrice;
                $totalAmount += $voucherPrice;
            }

            $sale = DataVoucherSale::create([
                'reference' => $this->reference('DVS'),
                'user_id' => $customer?->id,
                'walk_in_customer_name' => $customer ? null : trim($data['walk_in_customer_name']),
                'walk_in_customer_phone' => $customer ? null : trim($data['walk_in_customer_phone']),
                'subtotal' => $this->fromMinorUnits($totalAmount),
                'discount_amount' => '0.00',
                'total_amount' => $this->fromMinorUnits($totalAmount),
                'currency' => 'NGN',
                'status' => 'pending_payment',
                'payment_status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'sold_by' => $adminId,
            ]);

            $totalCost = 0;

            foreach ($vouchers as $voucher) {
                $unitCost = $this->toMinorUnits($voucher->batch->unit_cost);

                if ($unitCost < 0) {
                    throw new RuntimeException('Invalid voucher batch cost.');
                }

                $totalCost += $unitCost;

                $sale->items()->create([
                    'voucher_id' => $voucher->id,
                    'product_id' => $product->id,
                    'network' => $product->network,
                    'plan_name' => $product->plan_name,
                    'validity' => $product->validity,
                    'unit_price' => $this->fromMinorUnits($voucherPrices[$voucher->id]),
                    'unit_cost' => $this->fromMinorUnits($unitCost),
                    'currency' => 'NGN',
                ]);

                $voucher->forceFill([
                    'status' => 'reserved',
                    'reserved_sale_id' => $sale->id,
                    'reserved_until' => now()->addMinutes(30),
                ])->save();
            }

            $payment = DataVoucherPayment::create([
                'sale_id' => $sale->id,
                'reference' => $this->reference('DVP'),
                'payment_method' => $paymentMethod,
                'amount' => $this->fromMinorUnits($totalAmount),
                'currency' => 'NGN',
                'status' => $paymentMethod === 'bank_transfer' ? 'pending' : 'paid',
                'bank_account_id' => $bankAccount?->id,
                'transfer_reference' => $paymentMethod === 'bank_transfer'
                    ? trim($data['transfer_reference'])
                    : null,
                'transfer_bank_name' => $data['transfer_bank_name'] ?? null,
                'transfer_account_name' => $data['transfer_account_name'] ?? null,
                'recorded_by' => $adminId,
                'paid_at' => $paymentMethod === 'bank_transfer' ? null : now(),
            ]);

            if ($paymentMethod === 'wallet') {
                $this->walletService->debit(
                    $customer,
                    (float) $this->fromMinorUnits($totalAmount),
                    'data_voucher_sale',
                    'Payment for data voucher sale ' . $sale->reference,
                    $payment->reference
                );

                $this->settleSale($sale, $payment, $adminId);
            } elseif ($paymentMethod !== 'bank_transfer') {
                $this->settleSale($sale, $payment, $adminId);
            }

            $this->audit->record(
                'data_voucher.sale_created',
                $sale,
                null,
                [
                    'sale_reference' => $sale->reference,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'payment_method' => $paymentMethod,
                    'total_amount' => $sale->total_amount,
                    'payment_status' => $sale->payment_status,
                    'voucher_ids' => $vouchers->pluck('id')->all(),
                    'total_cost' => $this->fromMinorUnits($totalCost),
                ],
                $adminId,
                $sale->reference
            );

            return $sale->fresh(['items', 'payments', 'user']);
        }, 5);
    }

    public function verifyBankTransfer(
        int $paymentId,
        int $adminId,
        ?string $verificationNotes = null
    ): DataVoucherSale {
        return DB::transaction(function () use (
            $paymentId,
            $adminId,
            $verificationNotes
        ) {
            $payment = DataVoucherPayment::query()
                ->whereKey($paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $payment->payment_method !== 'bank_transfer' ||
                $payment->status !== 'pending'
            ) {
                $this->fail('payment', 'This bank transfer is not awaiting verification.');
            }

            $sale = DataVoucherSale::query()
                ->whereKey($payment->sale_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $sale->status !== 'pending_payment' ||
                $sale->payment_status !== 'pending'
            ) {
                $this->fail('payment', 'This sale is no longer awaiting payment.');
            }

            if (!$sale->items()->exists()) {
                throw new RuntimeException('The sale has no voucher items.');
            }

            $reservedCount = DataVoucher::query()
                ->where('reserved_sale_id', $sale->id)
                ->where('status', 'reserved')
                ->where('reserved_until', '>', now())
                ->count();

            if ($reservedCount !== $sale->items()->count()) {
                $this->fail(
                    'payment',
                    'The stock reservation has expired or is incomplete. Do not verify this transfer.'
                );
            }

            $bankAccount = TreasuryBankAccount::query()
                ->whereKey($payment->bank_account_id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$bankAccount) {
                $this->fail('payment', 'The receiving bank account is inactive or unavailable.');
            }

            $payment->forceFill([
                'status' => 'paid',
                'verified_by' => $adminId,
                'verified_at' => now(),
                'verification_notes' => $verificationNotes,
                'paid_at' => now(),
            ])->save();

            $this->settleSale($sale, $payment, $adminId);

            $this->audit->record(
                'data_voucher.bank_transfer_verified',
                $payment,
                ['status' => 'pending'],
                [
                    'status' => 'paid',
                    'sale_reference' => $sale->reference,
                    'verified_by' => $adminId,
                    'verified_at' => now()->toDateTimeString(),
                ],
                $adminId,
                $payment->reference
            );

            return $sale->fresh(['items', 'payments', 'user']);
        }, 5);
    }

    private function settleSale(
        DataVoucherSale $sale,
        DataVoucherPayment $payment,
        int $adminId
    ): void {
        $items = $sale->items()->lockForUpdate()->get();

        if ($items->isEmpty()) {
            throw new RuntimeException('Cannot settle a sale without voucher items.');
        }

        $vouchers = DataVoucher::query()
            ->where('reserved_sale_id', $sale->id)
            ->where('status', 'reserved')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($vouchers->count() !== $items->count()) {
            throw new RuntimeException('The reserved voucher stock no longer matches this sale.');
        }

        $totalCost = 0;

        foreach ($items as $item) {
            $totalCost += $this->toMinorUnits($item->unit_cost);
        }

        foreach ($vouchers as $voucher) {
            $voucher->forceFill([
                'status' => 'sold',
                'reserved_sale_id' => null,
                'reserved_until' => null,
                'sold_sale_id' => $sale->id,
                'sold_at' => now(),
            ])->save();
        }

        $sale->forceFill([
            'status' => 'completed',
            'payment_status' => 'paid',
            'paid_at' => now(),
        ])->save();

        $paymentAccount = match ($payment->payment_method) {
            'cash' => ['account_code' => '1170'],
            'pos' => ['account_code' => '1160'],
            'wallet' => ['account_code' => '2100'],
            'bank_transfer' => [
                'chart_of_account_id' => TreasuryBankAccount::query()
                    ->whereKey($payment->bank_account_id)
                    ->value('chart_of_account_id'),
            ],
            default => throw new RuntimeException('Unsupported voucher payment method.'),
        };

        if (empty($paymentAccount['chart_of_account_id']) && empty($paymentAccount['account_code'])) {
            throw new RuntimeException('The payment ledger account is not configured.');
        }

        $saleAmount = $this->toMinorUnits($sale->total_amount);
        $costAmount = $totalCost;

        $journal = $this->financialEvents->process(
            'data_voucher.sale_settlement',
            $sale->reference,
            'data_voucher_sale',
            (int) $sale->id,
            function () use (
                $sale,
                $payment,
                $paymentAccount,
                $saleAmount,
                $costAmount,
                $adminId
            ) {
                $lines = [
                    array_merge($paymentAccount, [
                        'debit' => $this->fromMinorUnits($saleAmount),
                        'credit' => '0.00',
                    ]),
                    [
                        'account_code' => '4500',
                        'debit' => '0.00',
                        'credit' => $this->fromMinorUnits($saleAmount),
                    ],
                ];

                if ($costAmount > 0) {
                    $lines[] = [
                        'account_code' => '5300',
                        'debit' => $this->fromMinorUnits($costAmount),
                        'credit' => '0.00',
                    ];

                    $lines[] = [
                        'account_code' => '1150',
                        'debit' => '0.00',
                        'credit' => $this->fromMinorUnits($costAmount),
                    ];
                }

                return $this->journalPosting->post(
                    [
                        'entry_number' => $this->reference('DVJ'),
                        'reference' => $sale->reference,
                        'event_type' => 'data_voucher_sale',
                        'description' => 'Data voucher sale ' . $sale->reference,
                        'source_type' => 'data_voucher_sale',
                        'source_id' => $sale->id,
                        'currency' => 'NGN',
                        'transaction_date' => now()->format('Y-m-d H:i:s'),
                    ],
                    $lines,
                    $adminId
                );
            }
        );

        if (!$journal) {
            throw new RuntimeException(
                'The voucher sale accounting journal was not posted. The sale has been rolled back.'
            );
        }

        $this->audit->record(
            'data_voucher.sale_settled',
            $sale,
            ['status' => 'pending_payment', 'payment_status' => 'pending'],
            [
                'status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => $payment->payment_method,
                'payment_reference' => $payment->reference,
                'quantity' => $items->count(),
                'total_amount' => $sale->total_amount,
                'total_cost' => $this->fromMinorUnits($costAmount),
                'gross_profit' => $this->fromMinorUnits(
                    $saleAmount - $costAmount
                ),
            ],
            $adminId,
            $sale->reference
        );
    }

    private function releaseExpiredReservations(): void
    {
        $expiredSales = DataVoucherSale::query()
            ->where('status', 'pending_payment')
            ->whereHas('vouchers', function ($query) {
                $query->where('status', 'reserved')
                    ->where('reserved_until', '<=', now());
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($expiredSales as $sale) {
            $expiredVouchers = DataVoucher::query()
                ->where('reserved_sale_id', $sale->id)
                ->where('status', 'reserved')
                ->where('reserved_until', '<=', now())
                ->lockForUpdate()
                ->get();

            if ($expiredVouchers->count() !== $sale->items()->count()) {
                continue;
            }

            foreach ($expiredVouchers as $voucher) {
                $voucher->forceFill([
                    'status' => 'in_stock',
                    'reserved_sale_id' => null,
                    'reserved_until' => null,
                ])->save();
            }

            $sale->forceFill([
                'status' => 'cancelled',
                'payment_status' => 'expired',
                'cancelled_at' => now(),
            ])->save();

            $sale->payments()
                ->where('status', 'pending')
                ->update(['status' => 'expired']);
        }
    }

    private function reference(string $prefix): string
    {
        return $prefix . '-' . strtoupper(Str::random(24));
    }

    private function toMinorUnits(mixed $amount): int
    {
        $value = trim((string) $amount);

        if (!preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $value)) {
            throw new RuntimeException('Invalid monetary value in voucher sale.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromMinorUnits(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad(
            (string) ($amount % 100),
            2,
            '0',
            STR_PAD_LEFT
        );
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
