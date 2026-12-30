<?php

namespace App\Console\Commands;

use App\Models\DataPurchaseOutbox;
use App\Models\DataTransaction;
use App\Services\Data\DataTransactionProcessor;
use App\Services\Providers\AccessVtuDataProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReconcileAccessVtuDataTransactions extends Command
{
    protected $signature = 'accessvtu:reconcile-data {--limit=50}';

    protected $description = 'Independently reconcile pending AccessVTU data transactions.';

    public function handle(
        AccessVtuDataProvider $provider,
        DataTransactionProcessor $processor
    ): int {
        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 200]]
        );

        if ($limit === false) {
            $this->error('Limit must be between 1 and 200.');
            return self::FAILURE;
        }

        $finalizedOutboxes = $this->finalizeResolvedOutboxes($limit);

        if ($finalizedOutboxes > 0) {
            $this->info(
                'Recovered '.$finalizedOutboxes
                .' outbox record(s) from already-resolved transactions.'
            );
        }

        if (!$provider->isAvailable()) {
            $this->error('AccessVTU is not configured. No transactions were checked.');
            return self::FAILURE;
        }

        /*
         * Reconcile older transactions without outbox records,
         * plus outbox transactions whose submission may have started.
         *
         * Never reconcile ready or processing outbox instructions.
         */
        $allOutboxTransactionIds = DB::table('data_purchase_outbox')
            ->select('data_transaction_id');

        $uncertainOutboxTransactionIds = DB::table('data_purchase_outbox')
            ->select('data_transaction_id')
            ->where('status', DataPurchaseOutbox::STATUS_SUBMISSION_UNKNOWN)
            ->where(function ($query) {
                $query->whereNull('next_reconcile_at')
                    ->orWhere('next_reconcile_at', '<=', now());
            });

        $transactions = DataTransaction::query()
            ->where('provider', 'accessvtu')
            ->where('status', 'pending')
            ->where(function ($query) use (
                $allOutboxTransactionIds,
                $uncertainOutboxTransactionIds
            ) {
                $query->whereNotIn('id', $allOutboxTransactionIds)
                    ->orWhereIn('id', $uncertainOutboxTransactionIds);
            })
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        if ($transactions->isEmpty()) {
            $this->info('No eligible pending AccessVTU data transactions were found.');
            return self::SUCCESS;
        }

        $counts = [
            'delivered' => 0,
            'pending' => 0,
            'unknown' => 0,
            'errors' => 0,
        ];

        foreach ($transactions as $transaction) {
            try {
                $result = $provider->checkDataTransactionStatus(
                    $transaction->reference
                );

                $outcome = $result['outcome'] ?? 'unknown';

                if (!in_array($outcome, ['delivered', 'pending', 'unknown'], true)) {
                    $outcome = 'unknown';
                }

                // Bound stored response evidence without changing verification decisions.
                $storedResult = $result;
                $responseJson = json_encode(
                    $result['response'] ?? null,
                    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                );

                if (is_string($responseJson) && strlen($responseJson) > 3072) {
                    $storedResult['response'] = [
                        'truncated' => true,
                        'original_bytes' => strlen($responseJson),
                        'request_id' => data_get($result, 'response.request-id')
                            ?? data_get($result, 'response.reference'),
                        'status' => data_get($result, 'response.Status')
                            ?? data_get($result, 'response.status'),
                    ];
                }

                $details = array_merge($storedResult, [
                    'verification_source' => 'accessvtu_transaction_query',
                    'status_check' => $storedResult,
                ]);

                $processor->processVerifiedOutcome(
                    $transaction,
                    $outcome,
                    $details
                );

                /*
                 * Finalize the outbox only after the transaction processor
                 * has committed a terminal successful or reversed status.
                 */
                $outbox = DataPurchaseOutbox::query()
                    ->where('data_transaction_id', $transaction->id)
                    ->where(
                        'status',
                        DataPurchaseOutbox::STATUS_SUBMISSION_UNKNOWN
                    )
                    ->first();

                if ($outbox) {
                    $outbox->update([
                        'last_reconciled_at' => now(),
                        'next_reconcile_at' => now()->addMinutes(5),
                        'last_error' => null,
                    ]);

                    $resolvedStatus = $transaction->fresh()->status;

                    if ($resolvedStatus === 'successful') {
                        $outbox->update([
                            'status' => DataPurchaseOutbox::STATUS_COMPLETED,
                            'completed_at' => now(),
                            'next_reconcile_at' => null,
                        ]);
                    } elseif ($resolvedStatus === 'reversed') {
                        $outbox->update([
                            'status' => DataPurchaseOutbox::STATUS_FAILED,
                            'completed_at' => now(),
                            'next_reconcile_at' => null,
                        ]);
                    }
                }

                $counts[$outcome]++;

                $this->line(
                    $transaction->reference . ': ' . strtoupper($outcome)
                );
            } catch (Throwable $exception) {
                logger()->warning('AccessVTU data reconciliation failed.', [
                    'exception_class' => get_class($exception),
                ]);

                // Back off failed checks without changing transaction status.
                DataPurchaseOutbox::query()
                    ->where('data_transaction_id', $transaction->id)
                    ->where(
                        'status',
                        DataPurchaseOutbox::STATUS_SUBMISSION_UNKNOWN
                    )
                    ->update([
                        'last_reconciled_at' => now(),
                        'next_reconcile_at' => now()->addMinutes(5),
                        'last_error' => 'Reconciliation exception: ' . get_class($exception),
                    ]);

                $counts['errors']++;

                $this->warn(
                    $transaction->reference
                    . ': verification error; transaction remains unresolved.'
                );
            }
        }

        $this->newLine();
        $this->info('AccessVTU reconciliation summary');

        $this->table(
            ['Result', 'Count'],
            [
                ['Delivered', $counts['delivered']],
                ['Pending', $counts['pending']],
                ['Unknown', $counts['unknown']],
                ['Errors', $counts['errors']],
            ]
        );

        return self::SUCCESS;
    }

    /**
     * Recover outbox records when a transaction was resolved but the
     * process stopped before synchronizing the outbox status.
     */
    private function finalizeResolvedOutboxes(int $limit): int
    {
        $outboxIds = DB::table('data_purchase_outbox as outbox')
            ->join(
                'data_transactions as transactions',
                'transactions.id',
                '=',
                'outbox.data_transaction_id'
            )
            ->where('outbox.provider', 'accessvtu')
            ->where(
                'outbox.status',
                DataPurchaseOutbox::STATUS_SUBMISSION_UNKNOWN
            )
            ->where('transactions.provider', 'accessvtu')
            ->whereIn('transactions.status', ['successful', 'reversed'])
            ->orderBy('outbox.id')
            ->limit($limit)
            ->pluck('outbox.id');

        $finalized = 0;

        foreach ($outboxIds as $outboxId) {
            $wasFinalized = DB::transaction(function () use ($outboxId) {
                $outboxSnapshot = DB::table('data_purchase_outbox')
                    ->where('id', $outboxId)
                    ->first(['data_transaction_id']);

                if (!$outboxSnapshot) {
                    return false;
                }

                $transaction = DataTransaction::query()
                    ->whereKey($outboxSnapshot->data_transaction_id)
                    ->lockForUpdate()
                    ->first();

                if (
                    !$transaction
                    || $transaction->provider !== 'accessvtu'
                    || !in_array($transaction->status, ['successful', 'reversed'], true)
                ) {
                    return false;
                }

                $outbox = DataPurchaseOutbox::query()
                    ->whereKey($outboxId)
                    ->lockForUpdate()
                    ->first();

                if (
                    !$outbox
                    || $outbox->provider !== 'accessvtu'
                    || $outbox->status !== DataPurchaseOutbox::STATUS_SUBMISSION_UNKNOWN
                ) {
                    return false;
                }

                $outbox->update([
                    'status' => $transaction->status === 'successful'
                        ? DataPurchaseOutbox::STATUS_COMPLETED
                        : DataPurchaseOutbox::STATUS_FAILED,
                    'completed_at' => now(),
                    'last_reconciled_at' => now(),
                    'next_reconcile_at' => null,
                    'last_error' => null,
                ]);

                return true;
            }, 5);

            if ($wasFinalized) {
                $finalized++;
            }
        }

        return $finalized;
    }

}
