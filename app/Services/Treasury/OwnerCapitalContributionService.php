<?php

namespace App\Services\Treasury;

use App\Models\ApiProvider;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\ProviderBalanceSnapshot;
use App\Models\TreasuryBankAccount;
use App\Models\TreasuryBankTransaction;
use App\Models\TreasuryOwnerAccount;
use App\Models\TreasuryOwnerCapitalContribution;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use DateTimeImmutable;
use Throwable;

class OwnerCapitalContributionService
{
    private const EVENT_TYPE = 'treasury.owner_capital';
    private const EVIDENCE_PREFIX = 'treasury/owner-capital-contributions/';

    public function __construct(
        private readonly FinancialEventProcessor $financialEventProcessor,
        private readonly JournalPostingService $journalPostingService
    ) {
    }

    /**
     * Register an owner capital contribution.
     *
     * Bank destination:
     *   bank_account_id, bank_transaction_id
     *
     * Provider destination:
     *   api_provider_id, provider_transaction_reference,
     *   provider_balance_before_snapshot_id,
     *   provider_balance_after_snapshot_id
     *
     * Evidence must already have been uploaded to private local storage.
     */
    public function register(array $data, int $recordedBy): TreasuryOwnerCapitalContribution
    {
        if ($recordedBy <= 0) {
            $this->fail('recorded_by', 'A valid recording administrator is required.');
        }

        $destination = strtolower(trim((string) ($data['destination_type'] ?? '')));

        if (!in_array($destination, ['bank', 'provider'], true)) {
            $this->fail('destination_type', 'Select either bank or provider as the contribution destination.');
        }

        $amount = $this->money($data['amount'] ?? null);
        $contributionDate = $this->normalizeDate((string) ($data['contribution_date'] ?? ''));
        $evidencePath = trim((string) ($data['evidence_path'] ?? ''));

        $this->assertEvidence($evidencePath);
        $evidenceHash = hash_file('sha256', Storage::disk('local')->path($evidencePath));

        if (!is_string($evidenceHash) || !preg_match('/^[a-f0-9]{64}$/', $evidenceHash)) {
            $this->fail('evidence_path', 'The evidence file could not be securely fingerprinted.');
        }

        $bankFields = [
            'bank_account_id',
            'bank_transaction_id',
        ];

        $providerFields = [
            'api_provider_id',
            'provider_transaction_reference',
            'provider_balance_before_snapshot_id',
            'provider_balance_after_snapshot_id',
        ];

        $present = static function (array $source, string $key): bool {
            return array_key_exists($key, $source)
                && $source[$key] !== null
                && $source[$key] !== '';
        };

        if ($destination === 'bank') {
            foreach ($providerFields as $field) {
                if ($present($data, $field)) {
                    $this->fail($field, 'Provider fields are not permitted for a bank contribution.');
                }
            }

            foreach ($bankFields as $field) {
                if (!$present($data, $field)) {
                    $this->fail($field, 'Both bank account and bank statement transaction are required.');
                }
            }
        } else {
            foreach ($bankFields as $field) {
                if ($present($data, $field)) {
                    $this->fail($field, 'Bank fields are not permitted for a direct provider contribution.');
                }
            }

            foreach ($providerFields as $field) {
                if (!$present($data, $field)) {
                    $this->fail($field, 'All provider reference and balance snapshot fields are required.');
                }
            }
        }

        return DB::transaction(function () use (
            $data,
            $recordedBy,
            $destination,
            $amount,
            $contributionDate,
            $evidencePath,
            $evidenceHash
        ) {
            $ownerAccount = TreasuryOwnerAccount::query()
                ->lockForUpdate()
                ->findOrFail((int) $data['owner_account_id']);

            $this->assertOwnerAccount($ownerAccount);

            $attributes = [
                'owner_account_id' => $ownerAccount->id,
                'destination_type' => $destination,
                'amount' => $amount,
                'currency' => 'NGN',
                'contribution_date' => $contributionDate,
                'reference' => $this->generateReference(),
                'description' => trim((string) ($data['description'] ?? '')) ?: null,
                'evidence_path' => $evidencePath,
                'evidence_sha256' => $evidenceHash,
                'status' => 'pending',
                'recorded_by' => $recordedBy,
            ];

            if ($destination === 'bank') {
                $bankAccount = TreasuryBankAccount::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['bank_account_id']);

                $bankTransaction = TreasuryBankTransaction::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['bank_transaction_id']);

                $this->assertBankContribution(
                    $bankAccount,
                    $bankTransaction,
                    $amount,
                    $contributionDate
                );

                $attributes['bank_account_id'] = $bankAccount->id;
                $attributes['bank_transaction_id'] = $bankTransaction->id;
            } else {
                $provider = ApiProvider::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['api_provider_id']);

                $this->assertAccessVtuProvider($provider);

                $providerReference = trim((string) $data['provider_transaction_reference']);

                if ($providerReference === '' || strlen($providerReference) > 150) {
                    $this->fail('provider_transaction_reference', 'Enter a valid provider transaction reference.');
                }

                $before = ProviderBalanceSnapshot::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['provider_balance_before_snapshot_id']);

                $after = ProviderBalanceSnapshot::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['provider_balance_after_snapshot_id']);

                $this->assertProviderSnapshots(
                    $provider,
                    $before,
                    $after,
                    $amount,
                    $contributionDate
                );

                $duplicate = TreasuryOwnerCapitalContribution::query()
                    ->where('api_provider_id', $provider->id)
                    ->where('provider_transaction_reference', $providerReference)
                    ->exists();

                if ($duplicate) {
                    $this->fail(
                        'provider_transaction_reference',
                        'This provider transaction reference has already been recorded.'
                    );
                }

                $attributes['api_provider_id'] = $provider->id;
                $attributes['provider_transaction_reference'] = $providerReference;
                $attributes['provider_balance_before_snapshot_id'] = $before->id;
                $attributes['provider_balance_after_snapshot_id'] = $after->id;
            }

            $contribution = TreasuryOwnerCapitalContribution::create($attributes);

            $this->audit(
                'treasury.owner_capital_contribution.registered',
                $contribution,
                null,
                [
                    'destination_type' => $destination,
                    'amount' => $amount,
                    'currency' => 'NGN',
                    'reference' => $contribution->reference,
                    'evidence_sha256' => $evidenceHash,
                ],
                $recordedBy
            );

            return $contribution->load([
                'ownerAccount',
                'bankAccount',
                'apiProvider',
                'bankTransaction',
                'providerBalanceBeforeSnapshot',
                'providerBalanceAfterSnapshot',
                'recorder',
            ]);
        }, 3);
    }

    /**
     * Independently verify and post an owner capital contribution.
     *
     * Bank:
     *   Dr linked bank asset
     *   Cr 3100 Owner Capital
     *
     * Direct AccessVTU:
     *   Dr 1130 Provider Wallet Assets
     *   Cr 3100 Owner Capital
     */
    public function verifyAndPost(
        int $contributionId,
        int $verifiedBy,
        ?string $verificationNote = null
    ): JournalEntry {
        if ($verifiedBy <= 0) {
            $this->fail('verified_by', 'A valid independent verifying administrator is required.');
        }

        $note = trim((string) $verificationNote);
        $postingStarted = false;

        try {
            return DB::transaction(function () use (
                $contributionId,
                $verifiedBy,
                $note,
                &$postingStarted
            ) {
                $contribution = TreasuryOwnerCapitalContribution::query()
                    ->lockForUpdate()
                    ->findOrFail($contributionId);

                if ($contribution->journal_entry_id !== null) {
                    $existingJournal = JournalEntry::query()
                        ->with('lines')
                        ->find($contribution->journal_entry_id);

                    if (
                        $contribution->status === 'verified' &&
                        $existingJournal &&
                        $existingJournal->status === 'posted'
                    ) {
                        return $existingJournal->load('lines.account');
                    }

                    throw new RuntimeException(
                        'The contribution has a journal reference but is not in a consistent verified state.'
                    );
                }

                if ($contribution->status !== 'pending') {
                    $this->fail('contribution', 'Only pending owner capital contributions can be verified.');
                }

                if ((int) $contribution->recorded_by === $verifiedBy) {
                    $this->fail(
                        'verified_by',
                        'The administrator who recorded this contribution cannot verify it.'
                    );
                }

                $this->assertEvidence((string) $contribution->evidence_path);

                $currentHash = hash_file(
                    'sha256',
                    Storage::disk('local')->path($contribution->evidence_path)
                );

                if (
                    !is_string($currentHash) ||
                    !hash_equals((string) $contribution->evidence_sha256, $currentHash)
                ) {
                    $this->fail(
                        'evidence_path',
                        'The evidence file has changed since registration. Verification is blocked.'
                    );
                }

                $ownerAccount = TreasuryOwnerAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($contribution->owner_account_id);

                $this->assertOwnerAccount($ownerAccount);

                $amount = $this->money($contribution->amount);
                $contributionDate = $contribution->contribution_date->format('Y-m-d H:i:s');

                if ($contribution->destination_type === 'bank') {
                    $bankAccount = TreasuryBankAccount::query()
                        ->lockForUpdate()
                        ->findOrFail($contribution->bank_account_id);

                    $bankTransaction = TreasuryBankTransaction::query()
                        ->lockForUpdate()
                        ->findOrFail($contribution->bank_transaction_id);

                    $this->assertBankContribution(
                        $bankAccount,
                        $bankTransaction,
                        $amount,
                        $contributionDate
                    );

                    $bankLedger = $this->assertBankLedger($bankAccount);
                    $debitAccount = $bankLedger;
                    $transactionDate = $bankTransaction->transaction_date->format('Y-m-d H:i:s');
                } elseif ($contribution->destination_type === 'provider') {
                    if ($note === '') {
                        $this->fail(
                            'verification_note',
                            'For direct provider contributions, record the receipt verification and reconciliation of all intervening provider wallet activity.'
                        );
                    }

                    $provider = ApiProvider::query()
                        ->lockForUpdate()
                        ->findOrFail($contribution->api_provider_id);

                    $this->assertAccessVtuProvider($provider);

                    $before = ProviderBalanceSnapshot::query()
                        ->lockForUpdate()
                        ->findOrFail($contribution->provider_balance_before_snapshot_id);

                    $after = ProviderBalanceSnapshot::query()
                        ->lockForUpdate()
                        ->findOrFail($contribution->provider_balance_after_snapshot_id);

                    $this->assertProviderSnapshots(
                        $provider,
                        $before,
                        $after,
                        $amount,
                        $contributionDate
                    );

                    $debitAccount = $this->assertAccountCode(
                        '1130',
                        'asset',
                        'debit'
                    );

                    $transactionDate = $contributionDate;
                } else {
                    $this->fail('destination_type', 'The contribution destination is invalid.');
                }

                $ownerCapital = $this->assertAccountCode(
                    '3100',
                    'equity',
                    'credit'
                );

                $eventReference = 'OWNER-CAPITAL-' . $contribution->id;

                $postingStarted = true;

                $journal = $this->financialEventProcessor->process(
                    self::EVENT_TYPE,
                    $eventReference,
                    TreasuryOwnerCapitalContribution::class,
                    $contribution->id,
                    function () use (
                        $contribution,
                        $debitAccount,
                        $ownerCapital,
                        $amount,
                        $transactionDate,
                        $verifiedBy
                    ) {
                        return $this->journalPostingService->post(
                            [
                                'entry_number' => 'OWNER-CAP-' . $contribution->id,
                                'reference' => 'OWNER-CAPITAL-' . $contribution->id,
                                'event_type' => self::EVENT_TYPE,
                                'source_type' => TreasuryOwnerCapitalContribution::class,
                                'source_id' => $contribution->id,
                                'description' => 'Verified owner capital contribution',
                                'transaction_date' => $transactionDate,
                                'currency' => 'NGN',
                            ],
                            [
                                [
                                    'account_code' => $debitAccount->account_code,
                                    'debit' => $amount,
                                    'credit' => '0.00',
                                    'description' => $contribution->destination_type === 'provider'
                                        ? 'Owner capital contributed directly to provider wallet'
                                        : 'Owner capital received into company bank account',
                                ],
                                [
                                    'account_code' => $ownerCapital->account_code,
                                    'debit' => '0.00',
                                    'credit' => $amount,
                                    'description' => 'Owner capital contribution',
                                ],
                            ],
                            $verifiedBy
                        );
                    }
                );

                if (!$journal instanceof JournalEntry || !$journal->exists || $journal->status !== 'posted') {
                    throw new RuntimeException('The owner capital contribution journal was not successfully posted.');
                }

                $oldValues = [
                    'status' => $contribution->status,
                    'journal_entry_id' => null,
                ];

                $contribution->status = 'verified';
                $contribution->verified_by = $verifiedBy;
                $contribution->verified_at = now();
                $contribution->verification_note = $note ?: $contribution->verification_note;
                $contribution->journal_entry_id = $journal->id;
                $contribution->save();

                if ($contribution->destination_type === 'bank') {
                    $bankTransaction->matched_journal_entry_id = $journal->id;
                    $bankTransaction->matched_at = now();
                    $bankTransaction->reconciliation_status = 'matched';
                    $bankTransaction->save();
                }

                $this->audit(
                    'treasury.owner_capital_contribution.verified_and_posted',
                    $contribution,
                    $oldValues,
                    [
                        'status' => 'verified',
                        'journal_entry_id' => $journal->id,
                        'verified_by' => $verifiedBy,
                        'amount' => $amount,
                        'debit_account_code' => $debitAccount->account_code,
                        'credit_account_code' => $ownerCapital->account_code,
                    ],
                    $verifiedBy
                );

                return $journal->load('lines.account');
            }, 3);
        } catch (Throwable $exception) {
            try {
                $contribution = TreasuryOwnerCapitalContribution::query()->find($contributionId);

                if (
                    $postingStarted &&
                    $contribution &&
                    $contribution->journal_entry_id === null
                ) {
                    $this->financialEventProcessor->recordFailure(
                        self::EVENT_TYPE,
                        'OWNER-CAPITAL-' . $contribution->id,
                        TreasuryOwnerCapitalContribution::class,
                        $contribution->id,
                        $exception
                    );
                }
            } catch (Throwable) {
                // Preserve the original verification/posting exception.
            }

            throw $exception;
        }
    }

    private function assertOwnerAccount(TreasuryOwnerAccount $account): void
    {
        if (
            $account->status !== 'active' ||
            strtoupper((string) $account->currency) !== 'NGN'
        ) {
            $this->fail('owner_account_id', 'The selected owner account must be active and denominated in NGN.');
        }
    }

    private function assertAccessVtuProvider(ApiProvider $provider): void
    {
        if (
            strtolower((string) $provider->code) !== 'accessvtu' ||
            !$provider->is_enabled
        ) {
            $this->fail('api_provider_id', 'Only the enabled AccessVTU provider is eligible for direct provider contributions.');
        }
    }

    private function assertBankContribution(
        TreasuryBankAccount $bankAccount,
        TreasuryBankTransaction $bankTransaction,
        string $amount,
        string $contributionDate
    ): void {
        if (
            !$bankAccount->is_active ||
            strtoupper((string) $bankAccount->currency) !== 'NGN' ||
            (int) $bankTransaction->bank_account_id !== (int) $bankAccount->id ||
            strtolower((string) $bankTransaction->transaction_type) !== 'credit' ||
            strtoupper((string) $bankTransaction->currency) !== 'NGN' ||
            $bankTransaction->matched_journal_entry_id !== null ||
            strtolower((string) $bankTransaction->reconciliation_status) !== 'unmatched' ||
            $bankTransaction->airtimeToCashSettlement()->exists() ||
            $bankTransaction->bankDeposit()->exists() ||
            $this->money($bankTransaction->amount) !== $amount ||
            $bankTransaction->transaction_date->format('Y-m-d') !== substr($contributionDate, 0, 10) ||
            TreasuryOwnerCapitalContribution::query()
                ->where('bank_transaction_id', $bankTransaction->id)
                ->exists()
        ) {
            $this->fail(
                'bank_transaction_id',
                'The linked bank statement credit must be an unused incoming NGN credit on the selected active account, with the exact amount and date.'
            );
        }
    }

    private function assertProviderSnapshots(
        ApiProvider $provider,
        ProviderBalanceSnapshot $before,
        ProviderBalanceSnapshot $after,
        string $amount,
        string $contributionDate
    ): void {
        if (
            (int) $before->api_provider_id !== (int) $provider->id ||
            (int) $after->api_provider_id !== (int) $provider->id ||
            strtoupper((string) $before->currency) !== 'NGN' ||
            strtoupper((string) $after->currency) !== 'NGN' ||
            strtolower((string) $before->balance_source) !== 'api' ||
            strtolower((string) $after->balance_source) !== 'api' ||
            strtolower((string) $before->verification_status) !== 'verified' ||
            strtolower((string) $after->verification_status) !== 'verified' ||
            $before->is_opening_snapshot ||
            $after->is_opening_snapshot ||
            !$before->recorded_at ||
            !$after->recorded_at ||
            $before->recorded_at->greaterThanOrEqualTo($after->recorded_at) ||
            $before->recorded_at->toDateString() !== substr($contributionDate, 0, 10) ||
            $after->recorded_at->toDateString() !== substr($contributionDate, 0, 10)
        ) {
            $this->fail(
                'provider_balance_after_snapshot_id',
                'The provider snapshots must be verified NGN API snapshots for the same provider, recorded chronologically on the contribution date.'
            );
        }

        $beforeBalance = $this->money($before->wallet_balance);
        $afterBalance = $this->money($after->wallet_balance);

        $beforeCents = $this->moneyToCents($beforeBalance);
        $afterCents = $this->moneyToCents($afterBalance);
        $contributionCents = $this->moneyToCents($amount);

        if ($afterCents <= $beforeCents || ($afterCents - $beforeCents) !== $contributionCents) {
            $this->fail(
                'provider_balance_after_snapshot_id',
                'The main provider wallet balance movement does not equal the recorded contribution. Cashback is excluded.'
            );
        }

        // A matching balance movement is supporting evidence only.
        // The independent verifier must separately validate the provider receipt/reference
        // and reconcile every intervening provider wallet transaction before posting.
    }

    private function moneyToCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function assertBankLedger(TreasuryBankAccount $bankAccount): ChartOfAccount
    {
        $bankAccount->load('chartOfAccount');
        $ledger = $bankAccount->chartOfAccount;

        $parent = ChartOfAccount::query()
            ->where('account_code', '1110')
            ->first();

        if (
            !$parent ||
            !$ledger ||
            !$parent->is_active ||
            (int) $ledger->parent_id !== (int) $parent->id ||
            $ledger->account_type !== 'asset' ||
            $ledger->normal_balance !== 'debit' ||
            !$ledger->is_active ||
            $ledger->children()->exists()
        ) {
            $this->fail(
                'bank_account_id',
                'The bank account must use an active individual debit-balance asset ledger under 1110.'
            );
        }

        return $ledger;
    }

    private function assertAccountCode(
        string $code,
        string $type,
        string $normalBalance
    ): ChartOfAccount {
        $account = ChartOfAccount::query()
            ->where('account_code', $code)
            ->lockForUpdate()
            ->first();

        if (
            !$account ||
            !$account->is_active ||
            $account->account_type !== $type ||
            $account->normal_balance !== $normalBalance ||
            $account->children()->exists()
        ) {
            $this->fail(
                'accounting',
                "Account {$code} must exist as an active individual {$type} account with {$normalBalance} normal balance."
            );
        }

        return $account;
    }

    private function assertEvidence(string $path): void
    {
        if (
            $path === '' ||
            strlen($path) > 500 ||
            !str_starts_with($path, self::EVIDENCE_PREFIX) ||
            str_contains($path, '..') ||
            !Storage::disk('local')->exists($path)
        ) {
            $this->fail(
                'evidence_path',
                'A valid privately stored owner capital evidence file is required.'
            );
        }
    }

    private function generateReference(): string
    {
        return 'OC-' . now()->format('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(5)));
    }

    private function normalizeDate(string $value): string
    {
        foreach (['!Y-m-d', '!Y-m-d H:i:s'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if (
                $date !== false &&
                ($errors === false || (
                    $errors['warning_count'] === 0 &&
                    $errors['error_count'] === 0
                ))
            ) {
                $expected = $format === '!Y-m-d'
                    ? $date->format('Y-m-d')
                    : $date->format('Y-m-d H:i:s');

                if ($expected === $value) {
                    if ($date > new DateTimeImmutable()) {
                        $this->fail('contribution_date', 'The contribution date cannot be in the future.');
                    }

                    return $date->format('Y-m-d H:i:s');
                }
            }
        }

        $this->fail(
            'contribution_date',
            'Use a valid contribution date (YYYY-MM-DD) or date-time (YYYY-MM-DD HH:MM:SS).'
        );
    }

    private function money(mixed $amount): string
    {
        if (!is_string($amount) && !is_int($amount)) {
            $this->fail('amount', 'Amounts must be supplied as strings or integers.');
        }

        $value = trim((string) $amount);

        if (!preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $value)) {
            $this->fail('amount', 'Enter a valid non-negative amount with at most two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '00');

        if (strlen($whole) > 15 || ((int) $whole === 0 && (int) $fraction === 0)) {
            $this->fail('amount', 'The amount must be positive and within the supported posting limit.');
        }

        return $whole . '.' . str_pad($fraction, 2, '0');
    }

    private function audit(
        string $action,
        TreasuryOwnerCapitalContribution $contribution,
        ?array $oldValues,
        array $newValues,
        int $userId
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => TreasuryOwnerCapitalContribution::class,
            'auditable_id' => $contribution->id,
            'reference' => $contribution->reference,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => json_encode($newValues),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
