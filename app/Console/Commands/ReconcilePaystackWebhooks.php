<?php

namespace App\Console\Commands;

use App\Models\WalletFunding;
use App\Services\PaymentService;
use App\Services\PaystackDedicatedAccountService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class ReconcilePaystackWebhooks extends Command
{
    protected $signature = 'paystack:reconcile-webhooks
        {--limit=50 : Maximum webhook events to process}
        {--retry-minutes=2 : Minimum delay before retrying pending events}
        {--stale-minutes=10 : Age after which processing events can be recovered}';

    protected $description = 'Reconcile pending and interrupted Paystack webhook events safely';

    public function handle(
        PaymentService $paymentService,
        PaystackDedicatedAccountService $dedicatedAccountService
    ): int {
        $limit = max(1, min((int) $this->option('limit'), 200));
        $retryMinutes = max(1, (int) $this->option('retry-minutes'));
        $staleMinutes = max(10, (int) $this->option('stale-minutes'));

        $processed = 0;
        $failed = 0;
        $unmatched = 0;

        $this->info('Starting Paystack webhook reconciliation.');

        for ($i = 0; $i < $limit; $i++) {
            $event = $this->claimNextEvent($retryMinutes, $staleMinutes);

            if (!$event) {
                break;
            }

            try {
                $payload = json_decode($event->payload, true);

                if (!is_array($payload)) {
                    $this->markUnmatched(
                        $event->id,
                        'Stored Paystack webhook payload is invalid JSON.'
                    );
                    $unmatched++;
                    continue;
                }

                $eventName = $event->event_name;

                if (in_array($eventName, [
                    'dedicatedaccount.assign.success',
                    'dedicatedaccount.assign.failed',
                ], true)) {
                    $account = $dedicatedAccountService
                        ->processAssignmentWebhook($payload);

                    $this->markProcessed($event->id);

                    Log::info('Paystack assignment event reconciled.', [
                        'event_id' => $event->id,
                        'event' => $eventName,
                        'virtual_account_id' => $account->id,
                        'user_id' => $account->user_id,
                    ]);

                    $processed++;
                    continue;
                }

                if ($eventName !== 'charge.success') {
                    $this->markUnmatched(
                        $event->id,
                        'Unsupported stored Paystack event; retained for review.'
                    );
                    $unmatched++;
                    continue;
                }

                $reference = data_get($payload, 'data.reference');

                if (!is_string($reference) || trim($reference) === '') {
                    $this->markUnmatched(
                        $event->id,
                        'Stored charge event has no valid payment reference.'
                    );
                    $unmatched++;
                    continue;
                }

                $reference = trim($reference);

                if (data_get($payload, 'data.channel') === 'dedicated_nuban') {
                    $funding = $paymentService
                        ->verifyAndFulfillDvaWalletFunding($reference);

                    if ($funding->status !== 'successful') {
                        throw new RuntimeException(
                            'DVA funding has not reached successful status.'
                        );
                    }
                } else {
                    $existingFunding = WalletFunding::query()
                        ->where('reference', $reference)
                        ->first();

                    if (!$existingFunding) {
                        $this->markUnmatched(
                            $event->id,
                            'Checkout reference does not match a BHK wallet funding record. Retained for review.'
                        );
                        $unmatched++;
                        continue;
                    }

                    $funding = $paymentService
                        ->verifyAndFulfillWalletFunding($reference);

                    if (!in_array($funding->status, [
                        'successful',
                        'failed',
                    ], true)) {
                        throw new RuntimeException(
                            'Checkout payment is not yet in a terminal state.'
                        );
                    }
                }

                $this->markProcessed($event->id);

                Log::info('Paystack charge event reconciled.', [
                    'event_id' => $event->id,
                    'reference' => $reference,
                    'funding_id' => $funding->id,
                    'funding_status' => $funding->status,
                ]);

                $processed++;
            } catch (Throwable $exception) {
                $failed++;

                DB::table('paystack_webhook_events')
                    ->where('id', $event->id)
                    ->where('status', 'processing')
                    ->update([
                        'status' => 'pending',
                        'error_message' => substr(
                            $exception->getMessage(),
                            0,
                            1000
                        ),
                        'updated_at' => now(),
                    ]);

                Log::error('Paystack webhook reconciliation failed.', [
                    'event_id' => $event->id,
                    'event' => $event->event_name,
                    'reference' => $event->reference,
                    'attempts' => $event->attempts,
                    'error' => $exception->getMessage(),
                    'exception' => get_class($exception),
                ]);

                $this->warn(
                    "Event {$event->id} retained for retry."
                );
            }
        }

        $this->newLine();
        $this->table(
            ['Result', 'Count'],
            [
                ['Processed', $processed],
                ['Retained for retry', $failed],
                ['Unmatched - retained for review', $unmatched],
            ]
        );

        return self::SUCCESS;
    }

    private function claimNextEvent(
        int $retryMinutes,
        int $staleMinutes
    ): ?object {
        return DB::transaction(function () use (
            $retryMinutes,
            $staleMinutes
        ) {
            $staleCutoff = now()->subMinutes($staleMinutes);

            $event = DB::table('paystack_webhook_events')
                ->where(function ($query) use (
                    $retryMinutes,
                    $staleCutoff
                ) {
                    $query->where(function ($pending) use ($retryMinutes) {
                        $pending->where('status', 'pending')
                            ->where(function ($age) use ($retryMinutes) {
                                $age->whereNull('last_attempt_at')
                                    ->orWhereRaw(
                                        'TIMESTAMPADD(MINUTE, LEAST(? * POW(2, LEAST(CAST(attempts AS SIGNED) - 1, 10)), 1440), last_attempt_at) <= ?',
                                        [$retryMinutes, now()]
                                    );
                            });
                    })->orWhere(function ($stale) use ($staleCutoff) {
                        $stale->where('status', 'processing')
                            ->whereNotNull('last_attempt_at')
                            ->where(
                                'last_attempt_at',
                                '<=',
                                $staleCutoff
                            );
                    });
                })
                ->orderBy('received_at')
                ->orderBy('id')
                ->lock('for update skip locked')
                ->first();

            if (!$event) {
                return null;
            }

            DB::table('paystack_webhook_events')
                ->where('id', $event->id)
                ->update([
                    'status' => 'processing',
                    'attempts' => DB::raw('attempts + 1'),
                    'last_attempt_at' => now(),
                    'error_message' => null,
                    'updated_at' => now(),
                ]);

            $event->status = 'processing';
            $event->attempts = (int) $event->attempts + 1;

            return $event;
        });
    }

    private function markProcessed(int $eventId): void
    {
        $updated = DB::table('paystack_webhook_events')
            ->where('id', $eventId)
            ->where('status', 'processing')
            ->update([
                'status' => 'processed',
                'processed_at' => now(),
                'error_message' => null,
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            throw new RuntimeException(
                "Webhook event {$eventId} could not be marked processed because its processing claim was lost."
            );
        }
    }

    private function markUnmatched(int $eventId, string $reason): void
    {
        $updated = DB::table('paystack_webhook_events')
            ->where('id', $eventId)
            ->where('status', 'processing')
            ->update([
                'status' => 'unmatched',
                'error_message' => substr($reason, 0, 1000),
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            throw new RuntimeException(
                "Webhook event {$eventId} could not be marked unmatched because its processing claim was lost."
            );
        }
    }
}
