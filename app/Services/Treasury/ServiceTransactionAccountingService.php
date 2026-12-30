<?php

namespace App\Services\Treasury;

use App\Models\JournalEntry;
use App\Models\TreasuryServiceTransaction;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ServiceTransactionAccountingService
{
    public function __construct(
        private FinancialEventProcessor $events,
        private JournalPostingService $journals
    ) {
    }

    /**
     * Post the wallet debit into pending service fulfilment liability.
     * This is required for every purchase, including pending and unknown outcomes.
     */
    public function recordPurchaseDebit(
        Model $source,
        string $serviceCode
    ): TreasuryServiceTransaction {
        return DB::transaction(function () use ($source, $serviceCode) {
            [$category, $amount] = $this->sourcePurchaseDetails($source, $serviceCode);
            $user = $source->user;

            if (!$user || !$user->id) {
                throw new RuntimeException('Service purchase has no valid wallet owner.');
            }

            $walletTransaction = WalletTransaction::query()
                ->where('external_reference', (string) $source->reference)
                ->where('user_id', $user->id)
                ->where('category', $category)
                ->where('type', 'debit')
                ->where('status', 'successful')
                ->lockForUpdate()
                ->first();

            if (!$walletTransaction) {
                throw new RuntimeException(
                    'The successful wallet debit for this service purchase could not be verified.'
                );
            }

            if ($this->minorUnits($walletTransaction->amount) !== $this->minorUnits($amount)) {
                throw new RuntimeException(
                    'The wallet debit amount does not match the service purchase amount.'
                );
            }

            $role = strtolower((string) $user->role);
            if (!in_array($role, ['customer', 'user', 'agent'], true)) {
                throw new RuntimeException('Unsupported wallet owner role for service accounting.');
            }

            $ownerType = $role === 'agent' ? 'agent' : 'customer';

            $record = TreasuryServiceTransaction::query()
                ->where('source_type', $source::class)
                ->where('source_id', $source->getKey())
                ->lockForUpdate()
                ->first();

            if (!$record) {
                $record = TreasuryServiceTransaction::create([
                    'source_type' => $source::class,
                    'source_id' => $source->getKey(),
                    'service_reference' => strtoupper($serviceCode)
                        . '-SERVICE-' . $source->getKey(),
                    'service_code' => $serviceCode,
                    'customer_or_agent_type' => $ownerType,
                    'wallet_transaction_id' => $walletTransaction->getKey(),
                    'service_amount' => $this->decimalAmount($amount),
                    'agent_commission' => $this->decimalAmount($source->commission ?? '0.00'),
                    'commission_status' => $ownerType === 'agent'
                        && $this->minorUnits($source->commission ?? '0.00') > 0
                            ? 'pending_review'
                            : 'not_applicable',
                    'delivery_status' => 'pending',
                    'accounting_status' => 'pending',
                ]);
            } else {
                if (
                    (int) $record->wallet_transaction_id !== (int) $walletTransaction->getKey()
                    || $this->minorUnits($record->service_amount) !== $this->minorUnits($amount)
                    || $record->service_code !== $serviceCode
                ) {
                    throw new RuntimeException(
                        'Existing Treasury service record does not match the verified wallet debit.'
                    );
                }
            }

            $walletLiabilityCode = $ownerType === 'agent' ? '2110' : '2100';

            if ($record->pending_journal_id) {
                $existingJournal = JournalEntry::query()
                    ->with('lines.account')
                    ->find($record->pending_journal_id);

                $this->assertPurchaseDebitJournal(
                    $existingJournal,
                    $record->service_amount,
                    $walletLiabilityCode,
                    'service.purchase_debit',
                    $source::class,
                    (int) $source->getKey()
                );

                return $record->fresh();
            }

            $eventReference = 'SERVICE-PURCHASE-' . $serviceCode . '-' . $source->getKey();

            $journal = $this->events->process(
                'service.purchase_debit',
                $eventReference,
                $source::class,
                (int) $source->getKey(),
                function () use (
                    $source,
                    $record,
                    $walletLiabilityCode,
                    $amount,
                    $serviceCode
                ): JournalEntry {
                    return $this->journals->post(
                        [
                            'entry_number' => 'SV-' . strtoupper($serviceCode) . '-P-' . $record->getKey(),
                            'reference' => 'SERVICE-' . strtoupper($serviceCode) . '-PURCHASE-' . $record->getKey(),
                            'event_type' => 'service.purchase_debit',
                            'source_type' => $source::class,
                            'source_id' => $source->getKey(),
                            'description' => ucfirst($serviceCode)
                                . ' purchase wallet debit pending delivery',
                            'transaction_date' => $source->created_at?->format('Y-m-d')
                                ?? now()->format('Y-m-d'),
                            'currency' => 'NGN',
                        ],
                        [
                            [
                                'account_code' => $walletLiabilityCode,
                                'debit' => $this->decimalAmount($amount),
                                'credit' => '0.00',
                            ],
                            [
                                'account_code' => '2120',
                                'debit' => '0.00',
                                'credit' => $this->decimalAmount($amount),
                            ],
                        ]
                    );
                }
            );

            if (!$journal) {
                throw new RuntimeException('The service purchase debit journal was not posted.');
            }

            $journal = JournalEntry::query()
                ->with('lines.account')
                ->find($journal->getKey());

            $this->assertPurchaseDebitJournal(
                $journal,
                $record->service_amount,
                $walletLiabilityCode,
                'service.purchase_debit',
                $source::class,
                (int) $source->getKey()
            );

            $record->forceFill([
                'pending_journal_id' => $journal->getKey(),
                'accounting_status' => 'pending_delivery',
            ])->save();

            return $record->fresh();
        }, 3);
    }

    /**
     * Recognize revenue only after independent delivery confirmation.
     */
    public function recordDelivery(
        Model $source,
        string $serviceCode,
        ?string $verifiedProviderCost = null,
        ?string $costSource = null
    ): TreasuryServiceTransaction {
        return DB::transaction(function () use (
            $source,
            $serviceCode,
            $verifiedProviderCost,
            $costSource
        ) {
            $record = $this->lockedRecord($source, $serviceCode);
            $this->assertPostedJournal($record->pending_journal_id);

            if ($record->failure_journal_id) {
                throw new RuntimeException(
                    'A failed service transaction cannot also be recognized as delivered.'
                );
            }

            $revenueCode = match ($serviceCode) {
                'airtime' => '4100',
                'data' => '4200',
                'cable_tv', 'electricity', 'epin' => '4300',
                default => throw new RuntimeException('Unsupported service revenue account.'),
            };

            if ($record->success_journal_id) {
                $journal = JournalEntry::query()
                    ->with('lines.account')
                    ->find($record->success_journal_id);

                $this->assertDeliveryJournal(
                    $journal,
                    $record->service_amount,
                    $revenueCode,
                    'service.delivery_success',
                    $source::class,
                    (int) $source->getKey()
                );
            } else {
                $journal = $this->events->process(
                    'service.delivery_success',
                    'SERVICE-DELIVERED-' . $serviceCode . '-' . $source->getKey(),
                    $source::class,
                    (int) $source->getKey(),
                    function () use ($source, $record, $revenueCode, $serviceCode): JournalEntry {
                        return $this->journals->post(
                            [
                                'entry_number' => 'SV-' . strtoupper($serviceCode) . '-S-' . $record->getKey(),
                                'reference' => 'SERVICE-' . strtoupper($serviceCode) . '-DELIVERED-' . $record->getKey(),
                                'event_type' => 'service.delivery_success',
                                'source_type' => $source::class,
                                'source_id' => $source->getKey(),
                                'description' => ucfirst($serviceCode)
                                    . ' revenue after independently confirmed delivery',
                                'transaction_date' => $source->resolved_at?->format('Y-m-d')
                                    ?? now()->format('Y-m-d'),
                                'currency' => 'NGN',
                            ],
                            [
                                [
                                    'account_code' => '2120',
                                    'debit' => $record->service_amount,
                                    'credit' => '0.00',
                                ],
                                [
                                    'account_code' => $revenueCode,
                                    'debit' => '0.00',
                                    'credit' => $record->service_amount,
                                ],
                            ]
                        );
                    }
                );

                if (!$journal) {
                    throw new RuntimeException('The service delivery journal was not posted.');
                }

                $journal = JournalEntry::query()
                    ->with('lines.account')
                    ->find($journal->getKey());

                $this->assertDeliveryJournal(
                    $journal,
                    $record->service_amount,
                    $revenueCode,
                    'service.delivery_success',
                    $source::class,
                    (int) $source->getKey()
                );
            }

            // Restore consistent Treasury state on both new and recovered
            // success-journal paths, without creating another journal.
            $record->forceFill([
                'success_journal_id' => $journal->getKey(),
                'delivery_status' => 'delivered',
                'accounting_status' => 'posted',
            ])->save();

            // Only the independently verified AccessVTU transaction amount
            // may create the prepaid provider-wallet cost journal.
            if ($verifiedProviderCost !== null) {
                if (
                    $serviceCode !== 'data'
                    || !is_numeric($verifiedProviderCost)
                    || (float) $verifiedProviderCost <= 0
                    || $costSource !== 'accessvtu_response_amount_ref_verified'
                ) {
                    throw new RuntimeException(
                        'Provider cost posting requires a positive, independently verified Data provider charge.'
                    );
                }

                $providerCost = number_format((float) $verifiedProviderCost, 2, '.', '');

                if ($record->provider_cost_journal_id) {
                    $costJournal = JournalEntry::query()
                        ->with('lines.account')
                        ->find($record->provider_cost_journal_id);

                    $this->assertProviderCostJournal(
                        $costJournal,
                        $providerCost,
                        'service.provider_cost',
                        $source::class,
                        (int) $source->getKey()
                    );

                    if (
                        $this->minorUnits($record->provider_cost ?? '0.00')
                        !== $this->minorUnits($providerCost)
                    ) {
                        throw new RuntimeException(
                            'The verified provider cost differs from the amount already journaled.'
                        );
                    }

                    if (
                        $record->provider_cost_status !== 'verified'
                        || $record->provider_cost_source !== $costSource
                    ) {
                        throw new RuntimeException(
                            'The existing provider-cost journal has inconsistent verification metadata.'
                        );
                    }
                } else {
                    $costJournal = $this->events->process(
                        'service.provider_cost',
                        'SERVICE-PROVIDER-COST-' . $serviceCode . '-' . $source->getKey(),
                        $source::class,
                        (int) $source->getKey(),
                        function () use ($source, $record, $providerCost, $serviceCode): JournalEntry {
                            return $this->journals->post(
                                [
                                    'entry_number' => 'SV-' . strtoupper($serviceCode) . '-C-' . $record->getKey(),
                                    'reference' => 'SERVICE-' . strtoupper($serviceCode) . '-PROVIDER-COST-' . $record->getKey(),
                                    'event_type' => 'service.provider_cost',
                                    'source_type' => $source::class,
                                    'source_id' => $source->getKey(),
                                    'description' => 'Verified AccessVTU Data provider charge from prepaid provider wallet',
                                    'transaction_date' => $source->resolved_at?->format('Y-m-d')
                                        ?? now()->format('Y-m-d'),
                                    'currency' => 'NGN',
                                ],
                                [
                                    [
                                        'account_code' => '5100',
                                        'debit' => $providerCost,
                                        'credit' => '0.00',
                                    ],
                                    [
                                        'account_code' => '1130',
                                        'debit' => '0.00',
                                        'credit' => $providerCost,
                                    ],
                                ]
                            );
                        }
                    );

                    if (!$costJournal) {
                        throw new RuntimeException('The verified provider-cost journal was not posted.');
                    }

                    // Also validate journals returned from an already-posted
                    // financial event before linking them to this Treasury row.
                    $costJournal = JournalEntry::query()
                        ->with('lines.account')
                        ->find($costJournal->getKey());

                    $this->assertProviderCostJournal(
                        $costJournal,
                        $providerCost,
                        'service.provider_cost',
                        $source::class,
                        (int) $source->getKey()
                    );

                    $record->forceFill([
                        'provider_cost' => $providerCost,
                        'provider_cost_status' => 'verified',
                        'provider_cost_source' => $costSource,
                        'provider_cost_journal_id' => $costJournal->getKey(),
                    ])->save();
                }
            } elseif ($record->provider_cost_journal_id) {
                // A retry without new cost evidence must preserve and fully
                // validate the previously posted provider-cost journal.
                if (
                    $record->provider_cost_status !== 'verified'
                    || $record->provider_cost_source !== 'accessvtu_response_amount_ref_verified'
                    || !$record->provider_cost
                    || (float) $record->provider_cost <= 0
                ) {
                    throw new RuntimeException(
                        'The existing provider-cost journal has incomplete verification metadata.'
                    );
                }

                $costJournal = JournalEntry::query()
                    ->with('lines.account')
                    ->find($record->provider_cost_journal_id);

                $this->assertProviderCostJournal(
                    $costJournal,
                    number_format((float) $record->provider_cost, 2, '.', ''),
                    'service.provider_cost',
                    $source::class,
                    (int) $source->getKey()
                );
            }

            return $record->fresh();
        }, 3);
    }

    public function recordFailureRefund(
        Model $source,
        string $serviceCode,
        WalletTransaction $refundTransaction,
        ?string $expectedCategory = null,
        ?string $expectedReference = null
    ): TreasuryServiceTransaction {
        return DB::transaction(function () use ($source, $serviceCode, $refundTransaction, $expectedCategory, $expectedReference) {
            $record = $this->lockedRecord($source, $serviceCode);
            $this->assertPostedJournal($record->pending_journal_id);

            if ($record->success_journal_id) {
                throw new RuntimeException('A delivered service cannot be processed as a failed refund.');
            }

            $user = $source->user;
            $expectedCategory ??= $serviceCode . '_refund';
            $expectedReference ??= strtoupper($serviceCode) . '-REFUND-' . $source->reference;

            if (
                !$user
                || (int) $refundTransaction->user_id !== (int) $user->id
                || $refundTransaction->type !== 'credit'
                || $refundTransaction->status !== 'successful'
                || $refundTransaction->category !== $expectedCategory
                || $refundTransaction->external_reference !== $expectedReference
                || $this->minorUnits($refundTransaction->amount) !== $this->minorUnits($record->service_amount)
            ) {
                throw new RuntimeException(
                    'The wallet refund does not match the verified failed service transaction.'
                );
            }

            $walletLiabilityCode = $record->customer_or_agent_type === 'agent'
                ? '2110'
                : '2100';

            if ($record->failure_journal_id) {
                $failureJournal = JournalEntry::query()
                    ->with('lines.account')
                    ->find($record->failure_journal_id);

                $this->assertFailureJournal(
                    $failureJournal,
                    $record->service_amount,
                    $walletLiabilityCode,
                    'service.delivery_failure',
                    $source::class,
                    (int) $source->getKey()
                );

                if (
                    $record->delivery_status !== 'failed'
                    || $record->accounting_status !== 'posted'
                ) {
                    throw new RuntimeException(
                        'The existing failure journal has inconsistent Treasury status.'
                    );
                }

                return $record->fresh();
            }

            $journal = $this->events->process(
                'service.delivery_failure',
                'SERVICE-FAILED-' . $serviceCode . '-' . $source->getKey(),
                $source::class,
                (int) $source->getKey(),
                function () use (
                    $source,
                    $record,
                    $walletLiabilityCode,
                    $refundTransaction,
                    $serviceCode
                ): JournalEntry {
                    return $this->journals->post(
                        [
                            'entry_number' => 'SV-' . strtoupper($serviceCode) . '-F-' . $record->getKey(),
                            'reference' => 'SERVICE-' . strtoupper($serviceCode) . '-FAILED-' . $record->getKey(),
                            'event_type' => 'service.delivery_failure',
                            'source_type' => $source::class,
                            'source_id' => $source->getKey(),
                            'description' => ucfirst($serviceCode)
                                . ' failed delivery and verified wallet refund',
                            'transaction_date' => $refundTransaction->created_at?->format('Y-m-d')
                                ?? now()->format('Y-m-d'),
                            'currency' => 'NGN',
                        ],
                        [
                            [
                                'account_code' => '2120',
                                'debit' => $record->service_amount,
                                'credit' => '0.00',
                            ],
                            [
                                'account_code' => $walletLiabilityCode,
                                'debit' => '0.00',
                                'credit' => $record->service_amount,
                            ],
                        ]
                    );
                }
            );

            if (!$journal) {
                throw new RuntimeException('The service failure refund journal was not posted.');
            }

            $journal = JournalEntry::query()
                ->with('lines.account')
                ->find($journal->getKey());

            $this->assertFailureJournal(
                $journal,
                $record->service_amount,
                $walletLiabilityCode,
                'service.delivery_failure',
                $source::class,
                (int) $source->getKey()
            );

            $record->forceFill([
                'failure_journal_id' => $journal->getKey(),
                'delivery_status' => 'failed',
                'accounting_status' => 'posted',
            ])->save();

            return $record->fresh();
        }, 3);
    }

    private function lockedRecord(
        Model $source,
        string $serviceCode
    ): TreasuryServiceTransaction {
        $record = TreasuryServiceTransaction::query()
            ->where('source_type', $source::class)
            ->where('source_id', $source->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if ($record->service_code !== $serviceCode) {
            throw new RuntimeException('Treasury service code does not match the source transaction.');
        }

        return $record;
    }

    private function sourcePurchaseDetails(Model $source, string $serviceCode): array
    {
        return match ($serviceCode) {
            'airtime' => [
                'airtime',
                $source->charged_amount ?? $source->amount,
            ],
            'data' => [
                'data_purchase',
                $source->amount,
            ],
            'cable_tv' => [
                'cable_tv',
                $source->amount,
            ],
            'electricity' => [
                'electricity',
                $source->amount,
            ],
            'epin' => [
                'epin',
                $source->amount,
            ],
            default => throw new RuntimeException('Unsupported service purchase type.'),
        };
    }

    private function assertPurchaseDebitJournal(
        ?JournalEntry $journal,
        string $expectedAmount,
        string $walletLiabilityCode,
        string $expectedEventType,
        string $expectedSourceType,
        int $expectedSourceId
    ): void {
        if (
            !$journal
            || !$journal->exists
            || $journal->status !== 'posted'
            || $journal->event_type !== $expectedEventType
            || $journal->source_type !== $expectedSourceType
            || (int) $journal->source_id !== $expectedSourceId
            || $journal->reversal_of_id !== null
        ) {
            throw new RuntimeException(
                'The service purchase journal is missing or does not match the wallet debit.'
            );
        }

        $lines = $journal->lines;

        if ($lines->count() !== 2) {
            throw new RuntimeException(
                'The service purchase journal must contain exactly two accounting lines.'
            );
        }

        $debitLine = $lines->first(
            fn ($line) => $line->account?->account_code === $walletLiabilityCode
        );

        $creditLine = $lines->first(
            fn ($line) => $line->account?->account_code === '2120'
        );

        if (
            !$debitLine
            || !$creditLine
            || $this->minorUnits($debitLine->debit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($debitLine->credit) !== 0
            || $this->minorUnits($creditLine->credit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($creditLine->debit) !== 0
        ) {
            throw new RuntimeException(
                'The service purchase journal accounts or amounts do not match the wallet debit.'
            );
        }
    }

    private function assertDeliveryJournal(
        ?JournalEntry $journal,
        string $expectedAmount,
        string $revenueCode,
        string $expectedEventType,
        string $expectedSourceType,
        int $expectedSourceId
    ): void {
        if (
            !$journal
            || !$journal->exists
            || $journal->status !== 'posted'
            || $journal->event_type !== $expectedEventType
            || $journal->source_type !== $expectedSourceType
            || (int) $journal->source_id !== $expectedSourceId
            || $journal->reversal_of_id !== null
        ) {
            throw new RuntimeException(
                'The service delivery journal is missing or is not posted.'
            );
        }

        $lines = $journal->lines;

        if ($lines->count() !== 2) {
            throw new RuntimeException(
                'The service delivery journal must contain exactly two accounting lines.'
            );
        }

        $debitLine = $lines->first(
            fn ($line) => $line->account?->account_code === '2120'
        );

        $creditLine = $lines->first(
            fn ($line) => $line->account?->account_code === $revenueCode
        );

        if (
            !$debitLine
            || !$creditLine
            || $this->minorUnits($debitLine->debit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($debitLine->credit) !== 0
            || $this->minorUnits($creditLine->credit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($creditLine->debit) !== 0
        ) {
            throw new RuntimeException(
                'The service delivery journal accounts or amounts do not match the Treasury transaction.'
            );
        }
    }

    private function assertProviderCostJournal(
        ?JournalEntry $journal,
        string $expectedAmount,
        string $expectedEventType,
        string $expectedSourceType,
        int $expectedSourceId
    ): void {
        if (
            !$journal
            || !$journal->exists
            || $journal->status !== 'posted'
            || $journal->event_type !== $expectedEventType
            || $journal->source_type !== $expectedSourceType
            || (int) $journal->source_id !== $expectedSourceId
            || $journal->reversal_of_id !== null
        ) {
            throw new RuntimeException(
                'The provider-cost journal is missing or is not posted.'
            );
        }

        $lines = $journal->lines;

        if ($lines->count() !== 2) {
            throw new RuntimeException(
                'The provider-cost journal must contain exactly two accounting lines.'
            );
        }

        $debitLine = $lines->first(
            fn ($line) => $line->account?->account_code === '5100'
        );

        $creditLine = $lines->first(
            fn ($line) => $line->account?->account_code === '1130'
        );

        if (
            !$debitLine
            || !$creditLine
            || $this->minorUnits($debitLine->debit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($debitLine->credit) !== 0
            || $this->minorUnits($creditLine->credit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($creditLine->debit) !== 0
        ) {
            throw new RuntimeException(
                'The provider-cost journal accounts or amounts do not match the verified provider charge.'
            );
        }
    }

    private function assertFailureJournal(
        ?JournalEntry $journal,
        string $expectedAmount,
        string $walletLiabilityCode,
        string $expectedEventType,
        string $expectedSourceType,
        int $expectedSourceId
    ): void {
        if (
            !$journal
            || !$journal->exists
            || $journal->status !== 'posted'
            || $journal->event_type !== $expectedEventType
            || $journal->source_type !== $expectedSourceType
            || (int) $journal->source_id !== $expectedSourceId
            || $journal->reversal_of_id !== null
        ) {
            throw new RuntimeException(
                'The service failure journal is missing or does not match the failed transaction.'
            );
        }

        $lines = $journal->lines;

        if ($lines->count() !== 2) {
            throw new RuntimeException(
                'The service failure journal must contain exactly two accounting lines.'
            );
        }

        $debitLine = $lines->first(
            fn ($line) => $line->account?->account_code === '2120'
        );

        $creditLine = $lines->first(
            fn ($line) => $line->account?->account_code === $walletLiabilityCode
        );

        if (
            !$debitLine
            || !$creditLine
            || $this->minorUnits($debitLine->debit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($debitLine->credit) !== 0
            || $this->minorUnits($creditLine->credit) !== $this->minorUnits($expectedAmount)
            || $this->minorUnits($creditLine->debit) !== 0
        ) {
            throw new RuntimeException(
                'The service failure journal accounts or amounts do not match the verified refund.'
            );
        }
    }

    private function assertPostedJournal(?int $journalId): void
    {
        if (!$journalId) {
            throw new RuntimeException('Required Treasury journal reference is missing.');
        }

        $journal = JournalEntry::query()->find($journalId);

        if (!$journal || $journal->status !== 'posted') {
            throw new RuntimeException('Referenced Treasury journal is missing or is not posted.');
        }
    }

    private function minorUnits(mixed $amount): int
    {
        $value = trim((string) $amount);

        if (!preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/', $value)) {
            throw new RuntimeException('Invalid monetary amount in service accounting.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = str_pad($fraction, 2, '0');

        if (strlen($whole) > 15) {
            throw new RuntimeException('Monetary amount exceeds supported precision.');
        }

        return ((int) $whole * 100) + (int) $fraction;
    }

    private function decimalAmount(mixed $amount): string
    {
        $minor = $this->minorUnits($amount);

        return intdiv($minor, 100) . '.' . str_pad(
            (string) ($minor % 100),
            2,
            '0',
            STR_PAD_LEFT
        );
    }
}
