<?php

namespace App\Http\Controllers;

use App\Models\PaymentLog;
use App\Models\WalletFunding;
use App\Services\PaymentService;
use App\Services\PaystackDedicatedAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Throwable;

class PaystackWebhookController extends Controller
{
    /**
     * Receive and securely process Paystack webhooks.
     *
     * This endpoint must NOT use auth().
     * Paystack calls it server-to-server.
     */
    public function handle(
        Request $request,
        PaymentService $paymentService,
        PaystackDedicatedAccountService $dedicatedAccountService
    ): Response {
        $secretKey = config(
            'services.paystack.secret_key'
        );

        if (!$secretKey) {
            Log::critical(
                'Paystack webhook rejected because the secret key is not configured.'
            );

            return response(
                'Webhook configuration error.',
                500
            );
        }

        /*
         * IMPORTANT:
         * Signature verification must use the exact raw
         * request body received from Paystack.
         */
        $payload = $request->getContent();

        $signature = $request->header(
            'x-paystack-signature'
        );

        if (!$signature) {
            Log::warning(
                'Paystack webhook rejected because the signature was missing.',
                [
                    'ip' => $request->ip(),
                ]
            );

            return response(
                'Missing signature.',
                401
            );
        }

        /*
         * Generate our expected HMAC-SHA512 signature.
         */
        $expectedSignature = hash_hmac(
            'sha512',
            $payload,
            $secretKey
        );

        /*
         * Timing-safe comparison.
         */
        if (!hash_equals(
            $expectedSignature,
            $signature
        )) {
            Log::warning(
                'Paystack webhook rejected because the signature was invalid.',
                [
                    'ip' => $request->ip(),
                ]
            );

            return response(
                'Invalid signature.',
                401
            );
        }

        /*
         * Decode the verified payload.
         */
        $event = json_decode(
            $payload,
            true
        );

        if (!is_array($event)) {
            Log::warning(
                'Paystack webhook rejected because the payload was invalid JSON.'
            );

            return response(
                'Invalid payload.',
                400
            );
        }

        $eventName = $event['event'] ?? null;

        /*
         * Persist relevant Paystack events before processing.
         * The raw signed body provides a stable idempotency key.
         */
        $supportedEvents = [
            'charge.success',
            'dedicatedaccount.assign.success',
            'dedicatedaccount.assign.failed',
        ];

        if (!in_array($eventName, $supportedEvents, true)) {
            Log::info(
                'Paystack webhook received an unsupported event.',
                ['event' => $eventName]
            );

            return response('Event received.', 200);
        }

        $eventData = is_array($event['data'] ?? null)
            ? $event['data']
            : [];

        $eventReference = $eventData['reference'] ?? null;
        $providerTransactionId = $eventData['id'] ?? null;

        DB::table('paystack_webhook_events')->insertOrIgnore([
            'event_key' => hash('sha256', $payload),
            'event_name' => $eventName,
            'reference' => is_scalar($eventReference)
                ? substr((string) $eventReference, 0, 100)
                : null,
            'provider_transaction_id' => is_scalar($providerTransactionId)
                ? substr((string) $providerTransactionId, 0, 100)
                : null,
            'status' => 'pending',
            'payload' => json_encode(
                $event,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            ),
            'attempts' => 0,
            'received_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /*
         * Claim the durable inbox event atomically.
         * The scheduled reconciler uses the same row-locking approach.
         */
        $eventKey = hash('sha256', $payload);

        if (!$this->claimWebhookEvent($eventKey)) {
            return response('Webhook event is already processing or queued for reconciliation.', 200);
        }

        /*
         * Process assignment events only after the event has been claimed.
         */
        if ($eventName !== 'charge.success') {

            try {
                $virtualAccount = $dedicatedAccountService
                    ->processAssignmentWebhook($event);

                DB::table('paystack_webhook_events')
                    ->where('event_key', $eventKey)
                    ->update([
                        'status' => 'processed',
                        'processed_at' => now(),
                        'error_message' => null,
                        'updated_at' => now(),
                    ]);

                Log::info('Paystack DVA assignment webhook processed.', [
                    'event' => $eventName,
                    'virtual_account_id' => $virtualAccount->id,
                    'user_id' => $virtualAccount->user_id,
                    'status' => $virtualAccount->status,
                ]);

                return response('DVA assignment event processed.', 200);
            } catch (Throwable $exception) {
                DB::table('paystack_webhook_events')
                    ->where('event_key', $eventKey)
                    ->update([
                        'status' => 'pending',
                        'error_message' => substr($exception->getMessage(), 0, 1000),
                        'updated_at' => now(),
                    ]);

                Log::error('Paystack DVA assignment webhook processing failed.', [
                    'event' => $eventName,
                    'event_key' => $eventKey,
                    'error' => $exception->getMessage(),
                    'exception' => get_class($exception),
                ]);

                return response(
                    'DVA assignment event retained for retry.',
                    500
                );
            }
        }

        /*
         * Extract the Paystack transaction reference.
         */
        $reference = data_get(
            $event,
            'data.reference'
        );

        if (
            !is_string($reference) ||
            trim($reference) === ''
        ) {
            $this->markWebhookEventUnmatched(
                $eventKey,
                'The signed charge.success event has no valid payment reference.'
            );
            Log::warning(
                'Paystack charge.success webhook did not contain a valid reference.'
            );

            return response(
                'Missing payment reference.',
                400
            );
        }

        $reference = trim($reference);

        /*
         * Dedicated NUBAN deposits use the receiving DVA account
         * for ownership verification. PaymentService independently
         * verifies the transaction directly with Paystack.
         */
        if (data_get($event, 'data.channel') === 'dedicated_nuban') {

            try {
                $processedFunding = $paymentService
                    ->verifyAndFulfillDvaWalletFunding($reference);

                if ($processedFunding->status !== 'successful') {
                    throw new \RuntimeException(
                        'DVA wallet funding has not reached successful status.'
                    );
                }

                DB::table('paystack_webhook_events')
                    ->where('event_key', $eventKey)
                    ->update([
                        'status' => 'processed',
                        'processed_at' => now(),
                        'error_message' => null,
                        'updated_at' => now(),
                    ]);

                Log::info('Paystack DVA wallet funding webhook processed.', [
                    'funding_id' => $processedFunding->id,
                    'user_id' => $processedFunding->user_id,
                    'reference' => $reference,
                ]);

                return response('DVA wallet funding processed successfully.', 200);
            } catch (Throwable $exception) {
                DB::table('paystack_webhook_events')
                    ->where('event_key', $eventKey)
                    ->update([
                        'status' => 'pending',
                        'error_message' => substr($exception->getMessage(), 0, 1000),
                        'updated_at' => now(),
                    ]);

                Log::error('Paystack DVA wallet funding webhook processing failed.', [
                    'reference' => $reference,
                    'error' => $exception->getMessage(),
                    'exception' => get_class($exception),
                ]);

                return response(
                    'DVA webhook processing failed; event retained for retry.',
                    500
                );
            }
        }


        /*
         * Find our wallet funding before attempting fulfillment.
         *
         * This prevents unrelated Paystack transactions from
         * being processed by the wallet system.
         */
        $funding = WalletFunding::where(
            'reference',
            $reference
        )->first();

        if (!$funding) {
            Log::warning(
                'Paystack webhook received for an unknown wallet funding reference.',
                [
                    'reference' => $reference,
                ]
            );

            /*
             * The webhook is validly signed, but the reference
             * does not belong to our wallet funding system.
             *
             * Return 200 so Paystack does not repeatedly retry
             * an event that our application cannot process.
             */
            $this->markWebhookEventUnmatched(
                $eventKey,
                'No matching BHK wallet funding reference was found. Retained for review.'
            );

            return response('Event received and retained for review.', 200);
        }

        /*
         * Create or update the payment log.
         *
         * payment_logs.reference is unique, so we keep one
         * primary log record for each payment reference.
         */
        $paymentLog = PaymentLog::firstOrCreate(
            [
                'reference' => $reference,
            ],
            [
                'provider' => 'paystack',
                'event' => 'charge.success',
                'status' => 'processing',
                'payload' => [
                    'webhook_received_at' =>
                        now()->toISOString(),

                    'event' => $eventName,

                    'reference' => $reference,
                ],
            ]
        );

        /*
         * If a previous webhook has already completed this
         * payment, do not perform the fulfillment again.
         *
         * PaymentService also performs its own idempotency
         * protection, so this is an additional safety layer.
         */
        if (
            $paymentLog->status === 'completed' &&
            $funding->status === 'successful'
        ) {
            $this->markWebhookEventProcessed($eventKey);

            return response(
                'Webhook already processed.',
                200
            );
        }

        $paymentLog->update([
            'event' => 'charge.success',
            'status' => 'processing',
            'payload' => array_merge(
                $paymentLog->payload ?? [],
                [
                    'webhook_received_at' =>
                        now()->toISOString(),

                    'event' => $eventName,

                    'reference' => $reference,

                    'paystack_transaction_id' =>
                        data_get(
                            $event,
                            'data.id'
                        ),

                    'channel' =>
                        data_get(
                            $event,
                            'data.channel'
                        ),

                    'currency' =>
                        data_get(
                            $event,
                            'data.currency'
                        ),

                    'amount' =>
                        data_get(
                            $event,
                            'data.amount'
                        ),
                ]
            ),
        ]);

        try {
            /*
             * PaymentService performs the actual verification
             * against Paystack before money is credited.
             *
             * We do NOT trust the webhook payload alone.
             */
            $processedFunding =
                $paymentService
                    ->verifyAndFulfillWalletFunding(
                        $reference
                    );

            /*
             * The shared service handles the actual wallet
             * credit and transaction idempotency.
             */
            if (
                $processedFunding->status ===
                'successful'
            ) {
                $paymentLog->update([
                    'status' => 'completed',
                    'event' => 'wallet.credit',
                    'processed_at' => now(),
                    'payload' => array_merge(
                        $paymentLog->payload ?? [],
                        [
                            'funding_id' =>
                                $processedFunding->id,

                            'provider_reference' =>
                                $processedFunding
                                    ->provider_reference,

                            'processed_at' =>
                                now()->toISOString(),
                        ]
                    ),
                ]);

                Log::info(
                    'Paystack wallet funding processed successfully.',
                    [
                        'funding_id' =>
                            $processedFunding->id,

                        'user_id' =>
                            $processedFunding->user_id,

                        'reference' =>
                            $reference,

                        'provider_reference' =>
                            $processedFunding
                                ->provider_reference,
                    ]
                );

                $this->markWebhookEventProcessed($eventKey);

                return response(
                    'Webhook processed successfully.',
                    200
                );
            }

            /*
             * A verified failed payment is terminal.
             * An abandoned payment is NOT terminal: Paystack may
             * subsequently confirm that the transaction succeeded.
             */
            if ($processedFunding->status === 'failed') {
                $paymentLog->update([
                    'status' => 'failed',
                    'event' => 'wallet.funding.failed',
                    'processed_at' => now(),
                    'payload' => array_merge(
                        $paymentLog->payload ?? [],
                        [
                            'funding_status' => 'failed',
                            'provider_reference' => $processedFunding->provider_reference,
                        ]
                    ),
                ]);

                $this->markWebhookEventProcessed($eventKey);

                return response(
                    'Webhook received. Payment was verified as failed.',
                    200
                );
            }

            if ($processedFunding->status === 'abandoned') {
                $paymentLog->update([
                    'status' => 'pending',
                    'event' => 'wallet.funding.abandoned',
                    'processed_at' => null,
                    'payload' => array_merge(
                        $paymentLog->payload ?? [],
                        [
                            'funding_status' => 'abandoned',
                            'provider_reference' => $processedFunding->provider_reference,
                            'reconciliation_required' => true,
                            'checked_at' => now()->toISOString(),
                        ]
                    ),
                ]);

                $this->releaseWebhookEvent(
                    $eventKey,
                    'Payment outcome is unresolved; awaiting reconciliation.'
                );

                return response(
                    'Payment outcome is unresolved. Please retry the webhook.',
                    500
                );
            }

            /*
             * PaymentService may leave the funding pending if
             * Paystack reports a non-success state.
             */
            $paymentLog->update([
                'status' => 'pending',
                'payload' => array_merge(
                    $paymentLog->payload ?? [],
                    [
                        'funding_status' =>
                            $processedFunding->status,

                        'checked_at' =>
                            now()->toISOString(),
                    ]
                ),
            ]);

            $this->releaseWebhookEvent(
                $eventKey,
                'Payment is not yet successful; awaiting reconciliation.'
            );

            return response(
                'Payment is not yet successful. Paystack should retry this webhook.',
                500
            );
        } catch (Throwable $exception) {
            /*
             * Do not mark the wallet funding as successful here.
             *
             * Paystack can retry the webhook, and the next attempt
             * can safely enter the same idempotent processing flow.
             */
            $paymentLog->update([
                'status' => 'pending',
                'error_message' =>
                    $exception->getMessage(),
                'payload' => array_merge(
                    $paymentLog->payload ?? [],
                    [
                        'processing_failed_at' =>
                            now()->toISOString(),
                    ]
                ),
            ]);

            Log::error(
                'Paystack wallet funding webhook processing failed.',
                [
                    'reference' => $reference,

                    'funding_id' =>
                        $funding->id,

                    'user_id' =>
                        $funding->user_id,

                    'error' =>
                        $exception->getMessage(),

                    'exception' =>
                        get_class($exception),
                ]
            );

            /*
             * Return 500 so Paystack can retry the webhook.
             *
             * The wallet is protected by the idempotency
             * mechanisms already implemented.
             */
            $this->releaseWebhookEvent(
                $eventKey,
                $exception->getMessage()
            );

            return response(
                'Webhook processing failed.',
                500
            );
        }
    }
    /**
     * Atomically claim a pending webhook event.
     * A recent failed attempt is left for the scheduled reconciler.
     */
    private function claimWebhookEvent(string $eventKey): bool
    {
        return DB::transaction(function () use ($eventKey): bool {
            $inboxEvent = DB::table('paystack_webhook_events')
                ->where('event_key', $eventKey)
                ->lockForUpdate()
                ->first();

            if (!$inboxEvent || $inboxEvent->status !== 'pending') {
                return false;
            }

            if (
                $inboxEvent->last_attempt_at &&
                \Carbon\Carbon::parse($inboxEvent->last_attempt_at)
                    ->gt(now()->subMinutes(2))
            ) {
                return false;
            }

            return DB::table('paystack_webhook_events')
                ->where('id', $inboxEvent->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'processing',
                    'attempts' => DB::raw('attempts + 1'),
                    'last_attempt_at' => now(),
                    'error_message' => null,
                    'updated_at' => now(),
                ]) === 1;
        });
    }

    private function markWebhookEventProcessed(string $eventKey): void
    {
        DB::table('paystack_webhook_events')
            ->where('event_key', $eventKey)
            ->where('status', 'processing')
            ->update([
                'status' => 'processed',
                'processed_at' => now(),
                'error_message' => null,
                'updated_at' => now(),
            ]);
    }

    private function releaseWebhookEvent(string $eventKey, string $error): void
    {
        DB::table('paystack_webhook_events')
            ->where('event_key', $eventKey)
            ->where('status', 'processing')
            ->update([
                'status' => 'pending',
                'error_message' => substr($error, 0, 1000),
                'updated_at' => now(),
            ]);
    }

    private function markWebhookEventUnmatched(string $eventKey, string $reason): void
    {
        DB::table('paystack_webhook_events')
            ->where('event_key', $eventKey)
            ->where('status', 'processing')
            ->update([
                'status' => 'unmatched',
                'error_message' => substr($reason, 0, 1000),
                'updated_at' => now(),
            ]);
    }
}
