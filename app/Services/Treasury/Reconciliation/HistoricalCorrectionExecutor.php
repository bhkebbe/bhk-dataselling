<?php

namespace App\Services\Treasury\Reconciliation;

use App\Models\AirtimeTransaction;
use App\Models\HistoricalReconciliationBatch;
use App\Models\HistoricalReconciliationItem;
use App\Models\JournalEntry;
use App\Models\TreasuryFinancialEvent;
use App\Models\User;
use App\Models\WalletFunding;
use App\Models\WalletTransaction;
use App\Models\WalletTransfer;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use App\Services\Treasury\ServiceTransactionAccountingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class HistoricalCorrectionExecutor
{
    public function __construct(
        private FinancialEventProcessor $events,
        private JournalPostingService $journals,
        private ServiceTransactionAccountingService $serviceAccounting
    ) {
    }

    /**
     * Execute an approved historical correction batch.
     *
     * Each item is processed in its own database transaction.
     * Wallet balances are never credited or debited by this service.
     */
    public function executeBatch(
        int $batchId,
        string $expectedReference,
        int $actorId
    ): array {
        $actor = User::query()->findOrFail($actorId);

        if (strtolower((string) $actor->role) !== 'admin') {
            throw new RuntimeException(
                'Only an administrator may execute historical corrections.'
            );
        }

        $batch = HistoricalReconciliationBatch::query()->findOrFail($batchId);

        if (!hash_equals(
            (string) $batch->batch_reference,
            trim($expectedReference)
        )) {
            throw new RuntimeException(
                'The supplied batch reference does not match the selected batch.'
            );
        }

        if (!in_array($batch->status, ['draft', 'executing'], true)) {
            throw new RuntimeException(
                'Only a draft or partially executing batch can be executed.'
            );
        }

        $items = $batch->items()
            ->orderByRaw("
                CASE correction_type
                    WHEN 'wallet_funding_journal' THEN 1
                    WHEN 'wallet_transfer_journal' THEN 2
                    WHEN 'airtime_purchase_debit_journal' THEN 3
                    WHEN 'airtime_failure_refund_journal' THEN 4
                    ELSE 5
                END
            ")
            ->orderBy('id')
            ->get();

        if ($items->count() !== 25 || (int) $batch->item_count !== 25) {
            throw new RuntimeException(
                'The approved batch must contain exactly 25 correction items.'
            );
        }

        $this->assertAllApprovals($batch, $items);

        $batch->forceFill([
            'status' => 'executing',
        ])->save();

        $results = [
            'batch_reference' => $batch->batch_reference,
            'total' => $items->count(),
            'executed' => 0,
            'already_executed' => 0,
            'failed' => 0,
            'items' => [],
        ];

        foreach ($items as $item) {
            try {
                $result = DB::transaction(function () use (
                    $item,
                    $batch,
                    $actor
                ): array {
                    $lockedBatch = HistoricalReconciliationBatch::query()
                        ->lockForUpdate()
                        ->findOrFail($batch->id);

                    $lockedItem = HistoricalReconciliationItem::query()
                        ->where('batch_id', $lockedBatch->id)
                        ->lockForUpdate()
                        ->findOrFail($item->id);

                    if ($lockedItem->status === 'executed') {
                        $this->assertExecutedItemIntegrity($lockedItem);

                        return [
                            'status' => 'already_executed',
                            'journal_id' => $lockedItem->journal_entry_id,
                        ];
                    }

                    if ($lockedItem->validation_status !== 'valid') {
                        throw new RuntimeException(
                            'The correction item is not validated.'
                        );
                    }

                    $this->assertApproval($lockedItem, $actor);

                    $source = $this->resolveSource($lockedItem);

                    $this->assertCorrectionEventMapping($lockedItem, $source);

                    $this->assertSnapshotIntegrity($lockedItem, $source);

                    $journal = match ($lockedItem->correction_type) {
                        'wallet_funding_journal' =>
                            $this->executeFunding($lockedItem, $source, $actor),

                        'wallet_transfer_journal' =>
                            $this->executeTransfer($lockedItem, $source, $actor),

                        'airtime_purchase_debit_journal' =>
                            $this->executeAirtimePurchase($lockedItem, $source),

                        'airtime_failure_refund_journal' =>
                            $this->executeAirtimeRefund($lockedItem, $source),

                        default => throw new RuntimeException(
                            'Unsupported historical correction type.'
                        ),
                    };

                    if (!$journal || $journal->status !== 'posted') {
                        throw new RuntimeException(
                            'The correction did not produce a verified posted journal.'
                        );
                    }

                    $lockedItem->forceFill([
                        'journal_entry_id' => $journal->getKey(),
                        'status' => 'executed',
                        'executed_at' => now(),
                    ])->save();

                    return [
                        'status' => 'executed',
                        'journal_id' => $journal->getKey(),
                    ];
                }, 3);

                if ($result['status'] === 'executed') {
                    $results['executed']++;
                } else {
                    $results['already_executed']++;
                }

                $results['items'][] = [
                    'item_id' => $item->id,
                    'correction_reference' => $item->correction_reference,
                    ...$result,
                ];
            } catch (Throwable $exception) {
                $results['failed']++;

                $safeError = (
                    $exception instanceof RuntimeException
                    && ! $exception instanceof \Illuminate\Database\QueryException
                    && ! $exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException
                )
                    ? $exception->getMessage()
                    : 'Execution failed because of an internal error. Please contact technical support.';

                $results['items'][] = [
                    'item_id' => $item->id,
                    'correction_reference' => $item->correction_reference,
                    'status' => 'failed',
                    'error' => $safeError,
                ];

                \Illuminate\Support\Facades\Log::warning(
                    'Historical correction item execution failed.',
                    [
                        'item_id' => $item->id,
                        'correction_reference' => $item->correction_reference,
                        'exception' => get_class($exception),
                    ]
                );
            }
        }

        $remaining = $batch->items()
            ->where('status', '!=', 'executed')
            ->count();

        if ($remaining === 0) {
            $batch->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
                'reconciled_at' => now(),
            ])->save();
        } else {
            $batch->forceFill([
                'status' => 'executing',
            ])->save();
        }

        $results['remaining'] = $remaining;
        $results['batch_status'] = $batch->fresh()->status;

        return $results;
    }

    private function assertAllApprovals($batch, $items): void
    {
        $approvals = $batch->approvals()
            ->where('decision', 'approved')
            ->get();

        if ($approvals->count() !== 25) {
            throw new RuntimeException(
                'Exactly 25 approved correction records are required.'
            );
        }

        foreach ($items as $item) {
            $this->assertApproval($item, null);
        }
    }

    private function assertApproval(
        HistoricalReconciliationItem $item,
        ?User $actor
    ): void {
        $snapshot = $item->proposed_snapshot ?? [];

        $hash = hash(
            'sha256',
            json_encode(
                $snapshot,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
            )
        );

        if (!hash_equals((string) $item->snapshot_hash, $hash)) {
            throw new RuntimeException(
                "Snapshot integrity check failed for item {$item->id}."
            );
        }

        $approval = $item->approvals()
            ->where('decision', 'approved')
            ->where('approval_level', 1)
            ->where('approved_snapshot_hash', $hash)
            ->first();

        if (!$approval) {
            throw new RuntimeException(
                "A matching approval is missing for item {$item->id}."
            );
        }

        if (
            $actor
            && (int) $approval->approver_id !== (int) $actor->id
        ) {
            throw new RuntimeException(
                'The executing administrator must match the approved administrator.'
            );
        }
    }

    private function assertCorrectionEventMapping(
        HistoricalReconciliationItem $item,
        $source
    ): void {
        $expected = match ($item->correction_type) {
            'wallet_funding_journal' => $source instanceof WalletFunding
                ? ['paystack.wallet_funding', (string) $source->reference]
                : null,

            'wallet_transfer_journal' => $source instanceof WalletTransfer
                ? ['wallet.transfer', (string) $source->reference]
                : null,

            'airtime_purchase_debit_journal' => $source instanceof AirtimeTransaction
                ? [
                    'service.purchase_debit',
                    'SERVICE-PURCHASE-AIRTIME-' . $source->id,
                ]
                : null,

            'airtime_failure_refund_journal' => $source instanceof AirtimeTransaction
                ? [
                    'service.delivery_failure',
                    'SERVICE-FAILED-AIRTIME-' . $source->id,
                ]
                : null,

            default => null,
        };

        if (
            !$expected
            || $item->financial_event_type !== $expected[0]
            || $item->financial_event_reference !== $expected[1]
        ) {
            throw new RuntimeException(
                "Correction item {$item->id} has an invalid source or financial event mapping."
            );
        }
    }

    private function assertSnapshotIntegrity(
        HistoricalReconciliationItem $item,
        $source
    ): void {
        $snapshot = $item->proposed_snapshot ?? [];
        $sourceSnapshot = $snapshot['source'] ?? [];

        if (!is_array($sourceSnapshot)) {
            throw new RuntimeException('The approved source snapshot is invalid.');
        }

        if (
            $source::class !== $item->source_type
            || (int) $source->getKey() !== (int) $item->source_id
        ) {
            throw new RuntimeException('The live source identity has changed.');
        }

        if (
            isset($snapshot['source_updated_at'])
            && $source->updated_at?->toISOString() !== $snapshot['source_updated_at']
        ) {
            throw new RuntimeException(
                'The source record changed after approval. Reconciliation stopped.'
            );
        }

        foreach ($sourceSnapshot as $field => $approvedValue) {
            $liveValue = $source->getAttribute($field);

            if (in_array($field, ['amount', 'charged_amount'], true)) {
                if (
                    $approvedValue !== null
                    && $liveValue !== null
                    && bccomp((string) $approvedValue, (string) $liveValue, 2) !== 0
                ) {
                    throw new RuntimeException(
                        "Approved source amount changed: {$field}."
                    );
                }

                continue;
            }

            if (str_ends_with($field, '_at')) {
                $approved = $this->normaliseDateValue($approvedValue);
                $live = $this->normaliseDateValue($liveValue);
            } else {
                $approved = $this->normaliseValue($approvedValue);
                $live = $this->normaliseValue($liveValue);
            }

            if ($approved !== $live) {
                throw new RuntimeException(
                    "Approved source field changed: {$field}."
                );
            }
        }

        if (
            bccomp(
                (string) $item->proposed_amount,
                (string) $item->original_amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'The proposed correction amount differs from the approved original amount.'
            );
        }
    }

    private function normaliseDateValue($value): string
    {
        if ($value === null) {
            return '__NULL__';
        }

        if ($value instanceof \DateTimeInterface) {
            $date = \DateTimeImmutable::createFromInterface($value);
        } else {
            $date = new \DateTimeImmutable(
                (string) $value,
                new \DateTimeZone('UTC')
            );
        }

        return $date
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s.u\Z');
    }

    private function normaliseValue($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_array($value) || is_object($value)) {
            return json_encode(
                $value,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES
            );
        }

        if ($value === null) {
            return '__NULL__';
        }

        return (string) $value;
    }

    private function resolveSource(HistoricalReconciliationItem $item)
    {
        $models = [
            WalletFunding::class,
            WalletTransfer::class,
            AirtimeTransaction::class,
        ];

        if (!in_array($item->source_type, $models, true)) {
            throw new RuntimeException('Unsupported correction source model.');
        }

        return $item->source_type::query()
            ->lockForUpdate()
            ->findOrFail($item->source_id);
    }

    private function executeFunding(
        HistoricalReconciliationItem $item,
        WalletFunding $funding,
        User $actor
    ): JournalEntry {
        $metadata = $funding->metadata ?? [];
        $verification = data_get($metadata, 'verification');

        $transactionId = data_get($verification, 'id');
        $paidAt = data_get($verification, 'paid_at');
        $verifiedReference = data_get($verification, 'reference');
        $verifiedStatus = strtolower((string) data_get($verification, 'status'));
        $verifiedCurrency = strtoupper((string) data_get($verification, 'currency'));
        $verifiedAmount = data_get($verification, 'amount');

        if (
            !$transactionId
            || !$paidAt
            || $verifiedStatus !== 'success'
            || $verifiedCurrency !== 'NGN'
            || (string) $verifiedReference !== (string) $funding->reference
        ) {
            throw new RuntimeException(
                'Paystack verification details are incomplete or do not match the funding record.'
            );
        }

        if (
            !is_numeric($verifiedAmount)
            || bccomp(
                bcdiv((string) $verifiedAmount, '100', 2),
                (string) $funding->amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'Verified Paystack amount does not match the funding amount.'
            );
        }

        $walletTransaction = WalletTransaction::query()
            ->where('user_id', $funding->user_id)
            ->where('wallet_id', $funding->wallet_id)
            ->where('category', 'wallet_funding')
            ->where('type', 'credit')
            ->where('status', 'successful')
            ->where('external_reference', (string) $transactionId)
            ->lockForUpdate()
            ->first();

        $metadataWalletTransactionId = data_get(
            $metadata,
            'wallet_transaction_id'
        );

        if (
            !$walletTransaction
            || (
                $metadataWalletTransactionId !== null
                && (string) $metadataWalletTransactionId
                    !== (string) $walletTransaction->id
            )
            || bccomp(
                (string) $walletTransaction->amount,
                (string) $funding->amount,
                2
            ) !== 0
        ) {
            throw new RuntimeException(
                'The successful wallet credit does not match verified Paystack funding.'
            );
        }

        $user = $funding->user;

        if (!$user || (int) $user->id !== (int) $funding->user_id) {
            throw new RuntimeException('The funding account owner could not be verified.');
        }

        $liabilityCode = strtolower((string) $user->role) === 'agent'
            ? '2110'
            : '2100';

        $providerPaidAt = Carbon::parse($paidAt)
            ->setTimezone(config('app.timezone', 'UTC'));

        $journal = $this->events->process(
            'paystack.wallet_funding',
            (string) $funding->reference,
            WalletFunding::class,
            (int) $funding->id,
            function () use (
                $funding,
                $actor,
                $liabilityCode,
                $providerPaidAt
            ): JournalEntry {
                return $this->journals->post(
                    [
                        'entry_number' => 'PS-WF-' . $funding->id,
                        'reference' => 'PAYSTACK-WALLET-FUNDING-' . $funding->id,
                        'event_type' => 'wallet_funding',
                        'source_type' => WalletFunding::class,
                        'source_id' => $funding->id,
                        'description' => 'Verified Paystack wallet funding: '
                            . $funding->reference,
                        'transaction_date' => $providerPaidAt->format('Y-m-d H:i:s'),
                        'currency' => 'NGN',
                    ],
                    [
                        [
                            'account_code' => '1120',
                            'debit' => (string) $funding->amount,
                            'credit' => '0.00',
                        ],
                        [
                            'account_code' => $liabilityCode,
                            'debit' => '0.00',
                            'credit' => (string) $funding->amount,
                        ],
                    ],
                    (int) $actor->id
                );
            }
        );

        if (!$journal) {
            throw new RuntimeException('Paystack funding journal was not posted.');
        }

        return $journal;
    }

    private function executeTransfer(
        HistoricalReconciliationItem $item,
        WalletTransfer $transfer,
        User $actor
    ): JournalEntry {
        if ($transfer->status !== 'completed') {
            throw new RuntimeException('Wallet transfer is not completed.');
        }

        $debit = WalletTransaction::query()
            ->where('external_reference', $transfer->reference . '-DEBIT')
            ->lockForUpdate()
            ->first();

        $credit = WalletTransaction::query()
            ->where('external_reference', $transfer->reference . '-CREDIT')
            ->lockForUpdate()
            ->first();

        if (
            !$debit || !$credit
            || $debit->type !== 'debit'
            || $credit->type !== 'credit'
            || $debit->category !== 'wallet_transfer'
            || $credit->category !== 'wallet_transfer'
            || $debit->status !== 'successful'
            || $credit->status !== 'successful'
            || (int) $debit->user_id !== (int) $transfer->sender_user_id
            || (int) $credit->user_id !== (int) $transfer->recipient_user_id
            || (int) $debit->wallet_id !== (int) $transfer->sender_wallet_id
            || (int) $credit->wallet_id !== (int) $transfer->recipient_wallet_id
            || bccomp((string) $debit->amount, (string) $transfer->amount, 2) !== 0
            || bccomp((string) $credit->amount, (string) $transfer->amount, 2) !== 0
        ) {
            throw new RuntimeException(
                'Transfer debit and credit records do not match the completed transfer.'
            );
        }

        $sender = $transfer->sender;
        $recipient = $transfer->recipient;

        if (
            !$sender
            || !$recipient
            || (int) $sender->id !== (int) $transfer->sender_user_id
            || (int) $recipient->id !== (int) $transfer->recipient_user_id
        ) {
            throw new RuntimeException('Transfer account owners could not be verified.');
        }

        $senderRole = strtolower((string) $sender->role);
        $recipientRole = strtolower((string) $recipient->role);

        if (
            !in_array($senderRole, ['customer', 'agent'], true)
            || !in_array($recipientRole, ['customer', 'agent'], true)
        ) {
            throw new RuntimeException(
                'Transfer sender or recipient has an unsupported wallet account role.'
            );
        }

        $senderCode = $senderRole === 'agent'
            ? '2110'
            : '2100';

        $recipientCode = strtolower((string) $recipient->role) === 'agent'
            ? '2110'
            : '2100';

        $journal = $this->events->process(
            'wallet.transfer',
            (string) $transfer->reference,
            WalletTransfer::class,
            (int) $transfer->id,
            function () use (
                $transfer,
                $senderCode,
                $recipientCode,
                $actor
            ): JournalEntry {
                return $this->journals->post(
                    [
                        'entry_number' => 'WT-' . $transfer->id,
                        'reference' => 'WALLET-TRANSFER-' . $transfer->id,
                        'event_type' => 'wallet.transfer',
                        'source_type' => WalletTransfer::class,
                        'source_id' => $transfer->id,
                        'description' => 'Wallet liability transfer: '
                            . $transfer->reference,
                        'transaction_date' => (
                            $transfer->completed_at ?? now()
                        )->format('Y-m-d H:i:s'),
                        'currency' => 'NGN',
                    ],
                    [
                        [
                            'account_code' => $senderCode,
                            'debit' => (string) $transfer->amount,
                            'credit' => '0.00',
                        ],
                        [
                            'account_code' => $recipientCode,
                            'debit' => '0.00',
                            'credit' => (string) $transfer->amount,
                        ],
                    ],
                    (int) $actor->id
                );
            }
        );

        if (!$journal) {
            throw new RuntimeException('Wallet transfer journal was not posted.');
        }

        return $journal;
    }

    private function executeAirtimePurchase(
        HistoricalReconciliationItem $item,
        AirtimeTransaction $airtime
    ): JournalEntry {
        $record = $this->serviceAccounting->recordPurchaseDebit(
            $airtime,
            'airtime'
        );

        if (!$record->pending_journal_id) {
            throw new RuntimeException(
                'The Airtime purchase accounting record has no pending journal.'
            );
        }

        return JournalEntry::query()
            ->whereKey($record->pending_journal_id)
            ->where('status', 'posted')
            ->firstOrFail();
    }

    private function executeAirtimeRefund(
        HistoricalReconciliationItem $item,
        AirtimeTransaction $airtime
    ): JournalEntry {
        $purchaseItem = HistoricalReconciliationItem::query()
            ->where('batch_id', $item->batch_id)
            ->where('source_type', AirtimeTransaction::class)
            ->where('source_id', $airtime->id)
            ->where('correction_type', 'airtime_purchase_debit_journal')
            ->first();

        if (
            !$purchaseItem
            || $purchaseItem->status !== 'executed'
            || !$purchaseItem->journal_entry_id
        ) {
            throw new RuntimeException(
                'The corresponding Airtime purchase journal must be executed before its refund.'
            );
        }

        $refund = WalletTransaction::query()
            ->where('user_id', $airtime->user_id)
            ->where('type', 'credit')
            ->where('category', 'airtime_refund')
            ->where('status', 'successful')
            ->where('external_reference', (string) $airtime->refund_reference)
            ->lockForUpdate()
            ->first();

        if (!$refund) {
            throw new RuntimeException(
                'The matching successful Airtime refund transaction was not found.'
            );
        }

        $record = $this->serviceAccounting->recordFailureRefund(
            $airtime,
            'airtime',
            $refund,
            'airtime_refund',
            (string) $airtime->refund_reference
        );

        if (!$record->failure_journal_id) {
            throw new RuntimeException(
                'The Airtime failure accounting record has no refund journal.'
            );
        }

        return JournalEntry::query()
            ->whereKey($record->failure_journal_id)
            ->where('status', 'posted')
            ->firstOrFail();
    }

    private function assertExecutedItemIntegrity(
        HistoricalReconciliationItem $item
    ): void {
        $source = $this->resolveSource($item);
        $this->assertCorrectionEventMapping($item, $source);

        $journal = JournalEntry::query()
            ->whereKey($item->journal_entry_id)
            ->where('status', 'posted')
            ->first();

        if (!$journal) {
            throw new RuntimeException(
                'An executed correction item has no valid posted journal.'
            );
        }

        $event = TreasuryFinancialEvent::query()
            ->where('event_type', $item->financial_event_type)
            ->where('event_reference', $item->financial_event_reference)
            ->where('processing_status', 'posted')
            ->where('journal_entry_id', $journal->id)
            ->first();

        if (
            !$event
            || $event->source_type !== $item->source_type
            || (int) $event->source_id !== (int) $item->source_id
        ) {
            throw new RuntimeException(
                'Executed correction item does not match its posted financial event.'
            );
        }
    }
}
