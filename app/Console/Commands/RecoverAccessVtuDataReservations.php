<?php

namespace App\Console\Commands;

use App\Models\DataTransaction;
use App\Services\Providers\ProviderFundReservationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class RecoverAccessVtuDataReservations extends Command
{
    protected $signature = 'accessvtu:recover-data-reservations
                            {--limit=100 : Maximum reservations to inspect}
                            {--apply : Actually release eligible reservations}';

    protected $description = 'Safely inspect or recover abandoned AccessVTU data fund reservations.';

    public function handle(ProviderFundReservationService $reservations): int
    {
        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 500]]
        );

        if ($limit === false) {
            $this->error('Limit must be between 1 and 500.');
            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');

        $this->info(
            $apply
                ? 'APPLY MODE: eligible reservations may be released.'
                : 'DRY-RUN MODE: no reservations will be changed.'
        );

        $candidates = DB::table('provider_fund_reservations as r')
            ->join('data_transactions as dt', 'dt.id', '=', 'r.data_transaction_id')
            ->where('r.status', 'active')
            ->where('dt.provider', 'accessvtu')
            ->where('dt.status', 'failed')
            ->orderBy('r.id')
            ->limit($limit)
            ->pluck('r.data_transaction_id');

        if ($candidates->isEmpty()) {
            $this->info('No active reservations linked to failed AccessVTU transactions were found.');
            return self::SUCCESS;
        }

        $counts = [
            'eligible' => 0,
            'released' => 0,
            'skipped' => 0,
            'errors' => 0,
        ];

        foreach ($candidates as $transactionId) {
            try {
                $result = DB::transaction(function () use (
                    $transactionId,
                    $reservations,
                    $apply
                ) {
                    $transaction = DataTransaction::query()
                        ->whereKey($transactionId)
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$transaction
                        || $transaction->provider !== 'accessvtu'
                        || $transaction->status !== 'failed'
                    ) {
                        return ['eligible' => false, 'reason' => 'Transaction state changed or does not qualify.'];
                    }

                    $reservation = DB::table('provider_fund_reservations')
                        ->where('data_transaction_id', $transaction->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$reservation || $reservation->status !== 'active') {
                        return ['eligible' => false, 'reason' => 'Reservation is missing or is no longer active.'];
                    }

                    if (
                        trim((string) $transaction->provider_reference) !== ''
                        || trim((string) $transaction->refund_reference) !== ''
                    ) {
                        return ['eligible' => false, 'reason' => 'Provider or refund reference exists.'];
                    }

                    $walletTransaction = DB::table('wallet_transactions')
                        ->where(function ($query) use ($transaction) {
                            $query->where('external_reference', $transaction->reference)
                                ->orWhere('reference', $transaction->reference);
                        })
                        ->lockForUpdate()
                        ->first();

                    if ($walletTransaction) {
                        return ['eligible' => false, 'reason' => 'A matching wallet transaction exists.'];
                    }

                    $treasuryRecord = DB::table('treasury_service_transactions')
                        ->where('source_type', DataTransaction::class)
                        ->where('source_id', $transaction->id)
                        ->lockForUpdate()
                        ->first();

                    if ($treasuryRecord) {
                        return ['eligible' => false, 'reason' => 'A treasury service record exists.'];
                    }

                    $outboxRecord = DB::table('data_purchase_outbox')
                        ->where(function ($query) use ($transaction) {
                            $query->where('data_transaction_id', $transaction->id)
                                ->orWhere('reference', $transaction->reference);
                        })
                        ->lockForUpdate()
                        ->first();

                    if ($outboxRecord) {
                        return ['eligible' => false, 'reason' => 'An outbox instruction exists.'];
                    }

                    $journalEntry = DB::table('journal_entries')
                        ->where(function ($query) use ($transaction) {
                            $query->where(function ($sourceQuery) use ($transaction) {
                                $sourceQuery
                                    ->where('source_type', DataTransaction::class)
                                    ->where('source_id', $transaction->id);
                            })->orWhere(
                                'reference',
                                'SERVICE-PURCHASE-DATA-' . $transaction->id
                            );
                        })
                        ->lockForUpdate()
                        ->first();

                    if ($journalEntry) {
                        return ['eligible' => false, 'reason' => 'A matching journal entry exists.'];
                    }

                    if (!$apply) {
                        return ['eligible' => true, 'reason' => 'All recovery checks passed.'];
                    }

                    $reservations->releaseBeforeSubmission(
                        (int) $transaction->id,
                        'Automatic recovery: failed transaction; no wallet transaction, treasury record, outbox instruction, journal entry, provider reference or refund reference found.'
                    );

                    return ['eligible' => true, 'released' => true, 'reason' => 'Reservation released.'];
                }, 3);

                if (!$result['eligible']) {
                    $counts['skipped']++;
                    $this->warn(
                        'Transaction ID ' . $transactionId . ': SKIPPED - ' . $result['reason']
                    );
                    continue;
                }

                $counts['eligible']++;

                if (!empty($result['released'])) {
                    $counts['released']++;
                    $this->info('Transaction ID ' . $transactionId . ': RELEASED.');
                } else {
                    $this->line(
                        'Transaction ID ' . $transactionId . ': ELIGIBLE - ' . $result['reason']
                    );
                }
            } catch (Throwable $exception) {
                $counts['errors']++;

                logger()->error('AccessVTU reservation recovery failed.', [
                    'transaction_id' => $transactionId,
                    'exception_class' => get_class($exception),
                ]);

                $this->error(
                    'Transaction ID ' . $transactionId
                    . ': ERROR - reservation left unchanged. '
                    . get_class($exception)
                );
            }
        }

        $this->newLine();
        $this->info('AccessVTU reservation recovery summary');

        $this->table(
            ['Result', 'Count'],
            [
                ['Eligible', $counts['eligible']],
                ['Released', $counts['released']],
                ['Skipped', $counts['skipped']],
                ['Errors', $counts['errors']],
            ]
        );

        return $counts['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
