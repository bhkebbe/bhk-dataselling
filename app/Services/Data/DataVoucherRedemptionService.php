<?php

namespace App\Services\Data;

use App\Models\DataVoucher;
use App\Models\DataVoucherRedemption;
use App\Models\DataVoucherSale;
use App\Models\DataVoucherSaleItem;
use App\Models\WhatsAppConversation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DataVoucherRedemptionService
{
    public function __construct(
        private readonly DataVoucherPinService $pinService
    ) {
    }

    /**
     * Validate a purchased voucher and begin its WhatsApp redemption.
     *
     * The raw PIN is used only to calculate its HMAC lookup hash.
     * It is never stored in the redemption record.
     */
    public function begin(
        string $pin,
        string $waId,
        ?string $senderPhone = null
    ): DataVoucherRedemption {
        $waId = trim($waId);
        $senderPhone = $senderPhone !== null
            ? trim($senderPhone)
            : null;

        if ($waId === '' || strlen($waId) > 64) {
            throw new RuntimeException('Invalid WhatsApp sender.');
        }

        $pinHash = $this->pinService->hash($pin);

        return $this->beginWithPinHash(
            $pinHash,
            $waId,
            $senderPhone
        );
    }

    /**
     * Begin redemption using an already-calculated keyed voucher PIN hash.
     *
     * This allows webhook processing without persisting the raw voucher PIN.
     */
    public function beginWithPinHash(
        string $pinHash,
        string $waId,
        ?string $senderPhone = null
    ): DataVoucherRedemption {
        $pinHash = strtolower(trim($pinHash));
        $waId = trim($waId);
        $senderPhone = $senderPhone !== null
            ? trim($senderPhone)
            : null;

        if (!preg_match('/^[a-f0-9]{64}$/', $pinHash)) {
            throw new RuntimeException('Invalid voucher PIN hash.');
        }

        if ($waId === '' || strlen($waId) > 64) {
            throw new RuntimeException('Invalid WhatsApp sender.');
        }

        return DB::transaction(function () use (
            $pinHash,
            $waId,
            $senderPhone
        ) {
            $voucher = DataVoucher::query()
                ->where('pin_hash', $pinHash)
                ->lockForUpdate()
                ->first();

            if (!$voucher) {
                throw new RuntimeException(
                    'This voucher could not be verified. Check the PIN and try again.'
                );
            }

            $existing = DataVoucherRedemption::query()
                ->where('voucher_id', $voucher->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $pendingStatuses = [
                    'awaiting_recipient',
                    'awaiting_confirmation',
                ];

                if (in_array($existing->status, $pendingStatuses, true)) {
                    if ($existing->sender_wa_id === $waId) {
                        return $existing;
                    }

                    $previousConversation = WhatsAppConversation::query()
                        ->where('wa_id', $existing->sender_wa_id)
                        ->lockForUpdate()
                        ->first();

                    $previousConversationExpired = $previousConversation
                        && $previousConversation->expires_at
                        && !$previousConversation->expires_at->isFuture();

                    if ($previousConversationExpired) {
                        $previousConversation->update([
                            'state' => 'awaiting_pin',
                            'current_voucher_id' => null,
                            'recipient_phone' => null,
                            'context' => null,
                            'expires_at' => null,
                            'confirmed_at' => null,
                        ]);

                        $existing->update([
                            'sender_wa_id' => $waId,
                            'sender_phone' => $senderPhone ?: null,
                            'recipient_phone' => null,
                            'status' => 'awaiting_recipient',
                        ]);

                        return $existing->fresh();
                    }
                }

                throw new RuntimeException(
                    'This voucher already has a redemption record. Please contact support if you need assistance.'
                );
            }

            if ($voucher->status !== 'sold' || !$voucher->sold_sale_id) {
                throw new RuntimeException(
                    'This voucher has not been sold or is not eligible for redemption.'
                );
            }

            $sale = DataVoucherSale::query()
                ->whereKey($voucher->sold_sale_id)
                ->lockForUpdate()
                ->first();

            if (
                !$sale
                || $sale->status !== 'completed'
                || $sale->payment_status !== 'paid'
                || !$sale->paid_at
            ) {
                throw new RuntimeException(
                    'The voucher sale has not been fully completed and paid.'
                );
            }

            $saleItem = DataVoucherSaleItem::query()
                ->where('sale_id', $sale->id)
                ->where('voucher_id', $voucher->id)
                ->lockForUpdate()
                ->first();

            if (!$saleItem) {
                throw new RuntimeException(
                    'The voucher could not be matched to its original sale.'
                );
            }

            if ((int) $saleItem->product_id !== (int) $voucher->product_id) {
                throw new RuntimeException(
                    'The voucher product does not match its original sale record.'
                );
            }

            $product = $voucher->product()
                ->lockForUpdate()
                ->first();

            if (
                !$product
                || !$product->accessvtu_variation_id
                || (int) $product->accessvtu_variation_id < 1
                || $product->accessvtu_provider_cost === null
                || (float) $product->accessvtu_provider_cost <= 0
            ) {
                throw new RuntimeException(
                    'This voucher product is not ready for provider fulfillment. Please contact the administrator.'
                );
            }

            return DataVoucherRedemption::create([
                'sale_id' => $sale->id,
                'sale_item_id' => $saleItem->id,
                'voucher_id' => $voucher->id,
                'product_id' => $product->id,
                'reference' => 'DVR-' . Str::upper(Str::random(32)),
                'sender_wa_id' => $waId,
                'sender_phone' => $senderPhone ?: null,
                'network' => $saleItem->network,
                'plan_name' => $saleItem->plan_name,
                'validity' => $saleItem->validity,
                'provider_variation_id' => $product->accessvtu_variation_id,
                'selling_price' => $saleItem->unit_price,
                'provider_cost' => $product->accessvtu_provider_cost,
                'currency' => $saleItem->currency ?: 'NGN',
                'status' => 'awaiting_recipient',
            ]);
        }, 5);
    }
}
