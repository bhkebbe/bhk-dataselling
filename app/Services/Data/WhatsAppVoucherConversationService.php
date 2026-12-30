<?php

namespace App\Services\Data;

use App\Models\DataVoucherRedemption;
use App\Models\WhatsAppConversation;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WhatsAppVoucherConversationService
{
    private const TIMEOUT_MINUTES = 10;

    public function __construct(
        private readonly DataVoucherRedemptionService $redemptionService,
        private readonly NigerianPhoneNumber $phoneNumber
    ) {
    }

    public function start(
        string $pin,
        string $waId,
        ?string $senderPhone = null
    ): DataVoucherRedemption {
        $waId = trim($waId);

        if ($waId === '') {
            throw new RuntimeException('Invalid WhatsApp sender.');
        }

        return $this->startUsing(
            $waId,
            $senderPhone,
            fn () => $this->redemptionService->begin(
                $pin,
                $waId,
                $senderPhone
            )
        );
    }

    /**
     * Start a voucher conversation using an already-calculated keyed PIN hash.
     * The raw voucher PIN is never passed into this method.
     */
    public function startWithPinHash(
        string $pinHash,
        string $waId,
        ?string $senderPhone = null
    ): DataVoucherRedemption {
        $waId = trim($waId);

        if ($waId === '') {
            throw new RuntimeException('Invalid WhatsApp sender.');
        }

        return $this->startUsing(
            $waId,
            $senderPhone,
            fn () => $this->redemptionService->beginWithPinHash(
                $pinHash,
                $waId,
                $senderPhone
            )
        );
    }

    /**
     * Shared, locked conversation initialization for both PIN entry methods.
     */
    private function startUsing(
        string $waId,
        ?string $senderPhone,
        callable $beginRedemption
    ): DataVoucherRedemption {
        return DB::transaction(function () use (
            $waId,
            $senderPhone,
            $beginRedemption
        ) {
            $conversation = WhatsAppConversation::query()
                ->where('wa_id', $waId)
                ->lockForUpdate()
                ->first();

            $active = $conversation
                && $conversation->expires_at
                && $conversation->expires_at->isFuture();

            // Require the sender to continue an existing active conversation.
            // This check happens before creating or retrieving a redemption.
            if ($active) {
                throw new RuntimeException(
                    'You already have an active voucher redemption. Please continue the current conversation instead of sending another PIN.'
                );
            }

            // The redemption service uses the same database connection.
            // The sender conversation lock remains held by this transaction.
            $redemption = $beginRedemption();

            if (!in_array($redemption->status, [
                'awaiting_recipient',
                'awaiting_confirmation',
            ], true)) {
                throw new RuntimeException(
                    'This voucher redemption can no longer be continued.'
                );
            }

            // An expired confirmation must collect the recipient again.
            if ($redemption->status === 'awaiting_confirmation') {
                $redemption->update([
                    'recipient_phone' => null,
                    'status' => 'awaiting_recipient',
                ]);
            }

            $now = now();

            if (!$conversation) {
                $conversation = new WhatsAppConversation();
                $conversation->wa_id = $waId;
            }

            $conversation->phone_number = $senderPhone
                ?: $conversation->phone_number;

            $conversation->state = 'awaiting_recipient';
            $conversation->current_voucher_id = $redemption->voucher_id;
            $conversation->recipient_phone = null;
            $conversation->context = [
                'redemption_reference' => $redemption->reference,
            ];
            $conversation->last_activity_at = $now;
            $conversation->expires_at = $now->copy()->addMinutes(
                self::TIMEOUT_MINUTES
            );
            $conversation->confirmed_at = null;
            $conversation->save();

            return $redemption->fresh();
        }, 5);
    }

    public function setRecipient(
        string $waId,
        string $recipientPhone
    ): DataVoucherRedemption {
        $normalizedPhone = $this->phoneNumber->normalize(
            $recipientPhone
        );

        return DB::transaction(function () use (
            $waId,
            $normalizedPhone
        ) {
            $conversation = $this->activeConversation($waId);

            if ($conversation->state !== 'awaiting_recipient') {
                throw new RuntimeException(
                    'The conversation is not waiting for a recipient phone number.'
                );
            }

            $redemption = $this->redemptionFor($conversation);

            if ($redemption->status !== 'awaiting_recipient') {
                throw new RuntimeException(
                    'This redemption is no longer accepting a recipient number.'
                );
            }

            $now = now();

            $redemption->update([
                'recipient_phone' => $normalizedPhone,
                'status' => 'awaiting_confirmation',
            ]);

            $conversation->update([
                'recipient_phone' => $normalizedPhone,
                'state' => 'awaiting_confirmation',
                'last_activity_at' => $now,
                'expires_at' => $now->copy()->addMinutes(
                    self::TIMEOUT_MINUTES
                ),
            ]);

            return $redemption->fresh();
        }, 5);
    }

    public function confirm(
        string $waId,
        bool $confirmed
    ): DataVoucherRedemption {
        return DB::transaction(function () use (
            $waId,
            $confirmed
        ) {
            $conversation = $this->activeConversation($waId);

            if ($conversation->state !== 'awaiting_confirmation') {
                throw new RuntimeException(
                    'The conversation is not waiting for confirmation.'
                );
            }

            $redemption = $this->redemptionFor($conversation);

            if (
                $redemption->status !== 'awaiting_confirmation'
                || !$redemption->recipient_phone
            ) {
                throw new RuntimeException(
                    'The redemption is not ready for confirmation.'
                );
            }

            $now = now();

            if (!$confirmed) {
                $redemption->update([
                    'recipient_phone' => null,
                    'status' => 'awaiting_recipient',
                ]);

                $conversation->update([
                    'recipient_phone' => null,
                    'state' => 'awaiting_recipient',
                    'last_activity_at' => $now,
                    'expires_at' => $now->copy()->addMinutes(
                        self::TIMEOUT_MINUTES
                    ),
                    'confirmed_at' => null,
                ]);

                return $redemption->fresh();
            }

            $redemption->update([
                'status' => 'queued',
            ]);

            $conversation->update([
                'state' => 'confirmed',
                'last_activity_at' => $now,
                'expires_at' => null,
                'confirmed_at' => $now,
            ]);

            return $redemption->fresh();
        }, 5);
    }

    private function activeConversation(
        string $waId
    ): WhatsAppConversation {
        $conversation = WhatsAppConversation::query()
            ->where('wa_id', trim($waId))
            ->lockForUpdate()
            ->first();

        if (!$conversation) {
            throw new RuntimeException(
                'No active voucher redemption conversation was found. Please send your voucher PIN again.'
            );
        }

        if (
            !$conversation->expires_at
            || $conversation->expires_at->isPast()
        ) {
            throw new RuntimeException(
                'Your voucher conversation has expired after 10 minutes of inactivity. Please send your voucher PIN again.'
            );
        }

        return $conversation;
    }

    private function redemptionFor(
        WhatsAppConversation $conversation
    ): DataVoucherRedemption {
        $redemption = DataVoucherRedemption::query()
            ->where('voucher_id', $conversation->current_voucher_id)
            ->where('sender_wa_id', $conversation->wa_id)
            ->lockForUpdate()
            ->first();

        if (!$redemption) {
            throw new RuntimeException(
                'The voucher redemption could not be found. Please contact support.'
            );
        }

        return $redemption;
    }
}
