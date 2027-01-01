<?php

namespace App\Services\Epin;

use App\Models\EpinInventory;
use App\Models\EpinInventoryMovement;
use App\Models\EpinProduct;
use App\Models\EpinTransaction;
use App\Notifications\TransactionNotification;
use App\Services\Treasury\ServiceTransactionAccountingService;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class EpinInventoryFulfilmentService
{
    public function __construct(
        private WalletService $walletService,
        private ServiceTransactionAccountingService $treasuryAccounting
    ) {
    }

    /**
     * Fulfil a pending E-PIN transaction from existing inventory.
     *
     * Insufficient stock results in a full, idempotent wallet refund.
     * No supplier purchase is initiated by this service.
     */
    public function fulfil(EpinTransaction $transaction): string
    {
        $result = DB::transaction(function () use ($transaction): string {
            $lockedTransaction = EpinTransaction::query()
                ->whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->status === 'successful') {
                return 'already_delivered';
            }

            if ($lockedTransaction->status === 'reversed') {
                return 'already_refunded';
            }

            if ($lockedTransaction->status !== 'pending') {
                throw new RuntimeException(
                    'The E-PIN transaction is not eligible for fulfilment.'
                );
            }

            $product = EpinProduct::query()
                ->whereKey($lockedTransaction->epin_product_id)
                ->lockForUpdate()
                ->first();

            if (!$product || !$product->isActive()) {
                return $this->refundPurchase(
                    $lockedTransaction,
                    'The E-PIN product is unavailable.'
                );
            }

            $quantity = (int) $lockedTransaction->quantity;

            if ($quantity < 1 || $quantity > 20) {
                throw new RuntimeException(
                    'The E-PIN transaction quantity is invalid.'
                );
            }

            $expectedAmount = round(
                (float) $product->unit_price * $quantity,
                2
            );

            if (
                $this->minorUnits($expectedAmount)
                !== $this->minorUnits($lockedTransaction->amount)
            ) {
                throw new RuntimeException(
                    'The E-PIN transaction amount does not match the catalogue price.'
                );
            }

            $inventory = EpinInventory::query()
                ->where('epin_product_id', $product->id)
                ->where('status', 'available')
                ->orderBy('id')
                ->limit($quantity)
                ->lockForUpdate()
                ->get();

            if ($inventory->count() !== $quantity) {
                return $this->refundPurchase(
                    $lockedTransaction,
                    'Insufficient E-PIN inventory.'
                );
            }

            $now = now();

            /*
             * Reserve every PIN first. All changes remain inside this
             * transaction, so partial reservations cannot be committed.
             */
            foreach ($inventory as $item) {
                $previousStatus = $item->status;

                $item->forceFill([
                    'status' => 'reserved',
                    'reserved_by_transaction_id' => $lockedTransaction->id,
                    'reserved_at' => $now,
                    'reserved_until' => $now,
                    'updated_by' => null,
                ])->save();

                $this->recordMovement(
                    $item,
                    $lockedTransaction,
                    'reserved',
                    $previousStatus,
                    'reserved'
                );
            }

            /*
             * Commit the sale and associate each PIN with the purchase.
             */
            foreach ($inventory as $item) {
                $item->refresh();

                $item->forceFill([
                    'status' => 'sold',
                    'epin_transaction_id' => $lockedTransaction->id,
                    'sold_at' => $now,
                    'reserved_by_transaction_id' => null,
                    'reserved_at' => null,
                    'reserved_until' => null,
                    'updated_by' => null,
                ])->save();

                $this->recordMovement(
                    $item,
                    $lockedTransaction,
                    'sold',
                    'reserved',
                    'sold'
                );
            }

            $lockedTransaction->forceFill([
                'status' => 'successful',
            ])->save();

            $this->treasuryAccounting->recordDelivery(
                $lockedTransaction,
                'epin'
            );

            return 'delivered';
        }, 3);

        if (in_array($result, ['delivered', 'refunded'], true)) {
            $completedTransaction = $transaction->fresh(['user']);

            if ($completedTransaction?->user) {
                try {
                    if ($result === 'delivered') {
                        $completedTransaction->user->notify(
                            new TransactionNotification(
                                'E-PIN purchase successful',
                                'Your E-PIN purchase of ' .
                                    (int) $completedTransaction->quantity .
                                    ' PIN(s) was completed successfully. View your purchase history to access your PINs.',
                                'success'
                            )
                        );
                    } else {
                        $completedTransaction->user->notify(
                            new TransactionNotification(
                                'E-PIN purchase refunded',
                                'Your E-PIN purchase of ₦' .
                                    number_format(
                                        (float) $completedTransaction->amount,
                                        2
                                    ) .
                                    ' was unsuccessful. The full amount has been refunded to your wallet.',
                                'warning'
                            )
                        );
                    }
                } catch (\Throwable $notificationException) {
                    Log::warning(
                        'E-PIN transaction notification could not be delivered.',
                        [
                            'transaction_id' => $completedTransaction->id,
                            'user_id' => $completedTransaction->user_id,
                            'result' => $result,
                            'exception' => $notificationException->getMessage(),
                        ]
                    );
                }
            }
        }

        return $result;
    }

    /**
     * Refund a failed purchase and reverse its pending treasury liability.
     */
    private function refundPurchase(
        EpinTransaction $transaction,
        string $reason
    ): string {
        $user = $transaction->user;

        if (!$user) {
            throw new RuntimeException(
                'The E-PIN transaction owner could not be verified.'
            );
        }

        $refundReference = 'EPIN-REFUND-' . $transaction->reference;

        $refundTransaction = $this->walletService->credit(
            $user,
            (float) $transaction->amount,
            'epin_refund',
            'E-PIN purchase refund - ' . $reason,
            $refundReference
        );

        $this->treasuryAccounting->recordFailureRefund(
            $transaction,
            'epin',
            $refundTransaction,
            'epin_refund',
            $refundReference
        );

        $transaction->forceFill([
            'status' => 'reversed',
        ])->save();

        return 'refunded';
    }

    /**
     * Record inventory movement without storing PINs or fingerprints.
     */
    private function recordMovement(
        EpinInventory $inventory,
        EpinTransaction $transaction,
        string $movementType,
        ?string $previousStatus,
        string $newStatus
    ): void {
        EpinInventoryMovement::create([
            'inventory_id' => $inventory->id,
            'batch_id' => $inventory->batch_id,
            'epin_transaction_id' => $transaction->id,
            'actor_id' => null,
            'movement_type' => $movementType,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'metadata' => [
                'source' => 'customer_fulfilment',
            ],
        ]);
    }

    private function minorUnits(float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }
}
