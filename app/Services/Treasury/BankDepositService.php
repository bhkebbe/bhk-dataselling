<?php

namespace App\Services\Treasury;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\TreasuryBankAccount;
use App\Models\TreasuryBankDeposit;
use App\Models\TreasuryBankTransaction;
use App\Models\TreasuryOwnerAccount;
use App\Models\TreasuryOwnerTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BankDepositService
{
    private const EVENT_TYPE = 'treasury.bank_deposit';

    private const ALLOWED_ACCOUNTS = [
        'owner_loan' => ['2140'],
    ];

    public function __construct(
        private JournalPostingService $journalPostingService,
        private FinancialEventProcessor $financialEventProcessor
    ) {
    }

    /**
     * Register a deposit for independent verification.
     * Registration never posts a journal.
     */
    public function register(
        array $data,
        int $recordedBy,
        string $evidencePath
    ): TreasuryBankDeposit {
        if ($recordedBy <= 0) {
            $this->fail('recorded_by', 'A valid recording administrator is required.');
        }

        $amount = $this->money($data['amount'] ?? null);
        $sourceType = trim((string) ($data['source_type'] ?? ''));

        if (!isset(self::ALLOWED_ACCOUNTS[$sourceType])) {
            $this->fail('source_type', 'Select a supported and documented deposit source.');
        }

        $this->assertEvidence($evidencePath);

        $depositDate = $this->normalizeDate(
            (string) ($data['deposit_date'] ?? '')
        );

        if (strtotime($depositDate) > now()->timestamp) {
            $this->fail('deposit_date', 'A deposit date cannot be in the future.');
        }

        return DB::transaction(function () use (
            $data,
            $recordedBy,
            $evidencePath,
            $amount,
            $sourceType,
            $depositDate
        ) {
            $bankAccount = TreasuryBankAccount::query()
                ->lockForUpdate()
                ->findOrFail((int) ($data['bank_account_id'] ?? 0));

            $bankTransaction = TreasuryBankTransaction::query()
                ->lockForUpdate()
                ->findOrFail((int) ($data['bank_transaction_id'] ?? 0));

            $ownerTransaction = TreasuryOwnerTransaction::query()
                ->lockForUpdate()
                ->findOrFail((int) ($data['owner_transaction_id'] ?? 0));

            $ownerAccount = TreasuryOwnerAccount::query()
                ->lockForUpdate()
                ->findOrFail($ownerTransaction->owner_account_id);

            if (
                !$bankAccount->is_active ||
                strtoupper((string) $bankAccount->currency) !== 'NGN'
            ) {
                $this->fail('bank_account_id', 'Select an active NGN company bank account.');
            }

            if (
                (int) $bankTransaction->bank_account_id !== (int) $bankAccount->id ||
                strtolower((string) $bankTransaction->transaction_type) !== 'credit' ||
                strtoupper((string) $bankTransaction->currency) !== 'NGN' ||
                $bankTransaction->matched_journal_entry_id !== null ||
                strtolower((string) $bankTransaction->reconciliation_status) !== 'unmatched'
            ) {
                $this->fail(
                    'bank_transaction_id',
                    'The selected statement entry must be an unmatched incoming NGN credit for this bank account.'
                );
            }

            if (
                $bankTransaction->airtimeToCashSettlement()->exists() ||
                $bankTransaction->bankDeposit()->exists()
            ) {
                $this->fail(
                    'bank_transaction_id',
                    'This bank transaction is already linked to another settlement or deposit.'
                );
            }

            if (
                $ownerTransaction->transaction_type !== 'advance' ||
                $ownerTransaction->status !== 'pending' ||
                strtoupper((string) $ownerTransaction->currency) !== 'NGN' ||
                $ownerTransaction->journal_entry_id !== null ||
                (int) $ownerTransaction->recorded_by <= 0 ||
                $ownerTransaction->bankDeposit()->exists() ||
                (
                    $ownerTransaction->bank_account_id !== null &&
                    (int) $ownerTransaction->bank_account_id !== (int) $bankAccount->id
                ) ||
                $this->money($ownerTransaction->amount) !== $amount ||
                $ownerAccount->status !== 'active' ||
                strtoupper((string) $ownerAccount->currency) !== 'NGN'
            ) {
                $this->fail(
                    'owner_transaction_id',
                    'Select an unused pending NGN owner-loan advance for the exact deposit amount and bank account.'
                );
            }

            $bankLedger = $this->assertBankLedger($bankAccount);

            $counterAccount = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail((int) ($data['counter_account_id'] ?? 0));

            $this->assertCounterAccount($counterAccount, $sourceType);

            $statementAmount = $this->money($bankTransaction->amount);

            $status = $amount === $statementAmount
                ? 'pending'
                : 'mismatch';

            $bankReference = trim((string) ($data['bank_reference'] ?? ''));

            if ($bankReference !== '' && strlen($bankReference) > 150) {
                $this->fail('bank_reference', 'The bank reference is too long.');
            }

            if ($bankReference !== '') {
                $duplicate = TreasuryBankDeposit::query()
                    ->where('bank_account_id', $bankAccount->id)
                    ->where('bank_reference', $bankReference)
                    ->exists();

                if ($duplicate) {
                    $this->fail('bank_reference', 'This bank reference has already been recorded.');
                }
            }

            $deposit = TreasuryBankDeposit::create([
                'bank_account_id' => $bankAccount->id,
                'counter_account_id' => $counterAccount->id,
                'bank_transaction_id' => $bankTransaction->id,
                'owner_transaction_id' => $ownerTransaction->id,
                'amount' => $amount,
                'deposit_date' => $depositDate,
                'source_type' => $sourceType,
                'depositor_name' => trim((string) ($data['depositor_name'] ?? '')) ?: null,
                'bank_reference' => $bankReference ?: null,
                'evidence_path' => $evidencePath,
                'verification_status' => $status,
                'verification_note' => $status === 'mismatch'
                    ? 'Recorded amount does not match the linked bank statement credit. Investigation required.'
                    : (trim((string) ($data['verification_note'] ?? '')) ?: null),
                'recorded_by' => $recordedBy,
            ]);

            $this->audit(
                'treasury.bank_deposit.registered',
                $deposit,
                null,
                [
                    'bank_account_id' => $bankAccount->id,
                    'bank_transaction_id' => $bankTransaction->id,
                    'counter_account_id' => $counterAccount->id,
                    'source_type' => $sourceType,
                    'amount' => $amount,
                    'status' => $status,
                ],
                $recordedBy
            );

            return $deposit->load([
                'bankAccount',
                'counterAccount',
                'bankTransaction',
                'recorder',
            ]);
        }, 3);
    }

    /**
     * Independently verify a deposit and post:
     * Dr individual company bank ledger
     * Cr approved counterpart account
     */
    public function verifyAndPost(
        int $depositId,
        int $verifiedBy,
        ?string $verificationNote = null
    ): JournalEntry {
        if ($verifiedBy <= 0) {
            $this->fail('verified_by', 'A valid verifying administrator is required.');
        }

        return DB::transaction(function () use (
            $depositId,
            $verifiedBy,
            $verificationNote
        ) {
            $deposit = TreasuryBankDeposit::query()
                ->lockForUpdate()
                ->findOrFail($depositId);

            if ($deposit->journal_entry_id !== null) {
                $existingJournal = JournalEntry::query()
                    ->with('lines')
                    ->find($deposit->journal_entry_id);

                if (
                    $deposit->verification_status === 'verified' &&
                    $existingJournal &&
                    $existingJournal->status === 'posted'
                ) {
                    return $existingJournal;
                }

                throw new RuntimeException(
                    'Deposit journal reference exists but the deposit is not in a consistent verified state.'
                );
            }

            if ($deposit->verification_status !== 'pending') {
                $this->fail(
                    'deposit',
                    'Only pending exact-match deposits can be verified. Mismatches require investigation.'
                );
            }

            $this->assertEvidence((string) $deposit->evidence_path);

            if ((int) $deposit->recorded_by === $verifiedBy) {
                $this->fail(
                    'verified_by',
                    'The administrator who recorded this deposit cannot verify it.'
                );
            }

            $bankAccount = TreasuryBankAccount::query()
                ->lockForUpdate()
                ->findOrFail($deposit->bank_account_id);

            $bankTransaction = TreasuryBankTransaction::query()
                ->lockForUpdate()
                ->findOrFail($deposit->bank_transaction_id);

            $ownerTransaction = TreasuryOwnerTransaction::query()
                ->lockForUpdate()
                ->findOrFail($deposit->owner_transaction_id);

            $ownerAccount = TreasuryOwnerAccount::query()
                ->lockForUpdate()
                ->findOrFail($ownerTransaction->owner_account_id);

            $counterAccount = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($deposit->counter_account_id);

            $bankLedger = $this->assertBankLedger($bankAccount);
            $this->assertCounterAccount($counterAccount, (string) $deposit->source_type);

            if (
                $deposit->source_type !== 'owner_loan' ||
                $ownerTransaction->transaction_type !== 'advance' ||
                $ownerTransaction->status !== 'pending' ||
                strtoupper((string) $ownerTransaction->currency) !== 'NGN' ||
                $ownerTransaction->journal_entry_id !== null ||
                $ownerTransaction->bankDeposit()
                    ->where('id', '<>', $deposit->id)
                    ->exists() ||
                (
                    $ownerTransaction->bank_account_id !== null &&
                    (int) $ownerTransaction->bank_account_id !== (int) $bankAccount->id
                ) ||
                $this->money($ownerTransaction->amount) !== $this->money($deposit->amount) ||
                $ownerAccount->status !== 'active' ||
                strtoupper((string) $ownerAccount->currency) !== 'NGN' ||
                (int) $ownerTransaction->recorded_by === $verifiedBy
            ) {
                $this->fail(
                    'owner_transaction_id',
                    'The linked owner advance is no longer eligible for independent verification.'
                );
            }

            if (
                !$bankAccount->is_active ||
                strtoupper((string) $bankAccount->currency) !== 'NGN' ||
                (int) $bankTransaction->bank_account_id !== (int) $bankAccount->id ||
                strtolower((string) $bankTransaction->transaction_type) !== 'credit' ||
                strtoupper((string) $bankTransaction->currency) !== 'NGN' ||
                $bankTransaction->matched_journal_entry_id !== null ||
                strtolower((string) $bankTransaction->reconciliation_status) !== 'unmatched' ||
                $bankTransaction->airtimeToCashSettlement()->exists() ||
                $bankTransaction->bankDeposit()->where('id', '<>', $deposit->id)->exists()
            ) {
                $this->fail(
                    'bank_transaction',
                    'The linked bank statement credit is no longer eligible for deposit posting.'
                );
            }

            if (
                $this->money($deposit->amount) !== $this->money($bankTransaction->amount)
            ) {
                $this->fail(
                    'amount',
                    'The deposit and bank statement amounts do not match exactly. No journal was posted.'
                );
            }


            $amount = $this->money($deposit->amount);
            $transactionDate = $bankTransaction->transaction_date->format('Y-m-d H:i:s');

            $journal = $this->financialEventProcessor->process(
                self::EVENT_TYPE,
                'BANK-DEPOSIT-' . $deposit->id,
                TreasuryBankDeposit::class,
                $deposit->id,
                function () use (
                    $deposit,
                    $bankLedger,
                    $counterAccount,
                    $amount,
                    $transactionDate,
                    $verifiedBy
                ) {
                    return $this->journalPostingService->post(
                        [
                            'entry_number' => 'BANK-DEP-' . $deposit->id,
                            'reference' => 'BANK-DEPOSIT-' . $deposit->id,
                            'event_type' => self::EVENT_TYPE,
                            'source_type' => TreasuryBankDeposit::class,
                            'source_id' => $deposit->id,
                            'description' => 'Independently verified company bank deposit',
                            'transaction_date' => $transactionDate,
                            'currency' => 'NGN',
                        ],
                        [
                            [
                                'account_code' => $bankLedger->account_code,
                                'debit' => $amount,
                                'credit' => '0.00',
                                'description' => 'Verified incoming company bank deposit',
                            ],
                            [
                                'account_code' => $counterAccount->account_code,
                                'debit' => '0.00',
                                'credit' => $amount,
                                'description' => 'Verified deposit counterpart: ' . $deposit->source_type,
                            ],
                        ],
                        $verifiedBy
                    );
                }
            );

            if (!$journal instanceof JournalEntry || !$journal->exists || $journal->status !== 'posted') {
                throw new RuntimeException('The bank deposit journal was not successfully posted.');
            }

            $deposit->verification_status = 'verified';
            $deposit->verified_by = $verifiedBy;
            $deposit->verified_at = now();
            $deposit->verification_note = trim((string) $verificationNote) ?: $deposit->verification_note;
            $deposit->journal_entry_id = $journal->id;
            $deposit->save();

            $ownerTransaction->status = 'verified';
            $ownerTransaction->journal_entry_id = $journal->id;
            $ownerTransaction->bank_account_id = $bankAccount->id;
            $ownerTransaction->verified_by = $verifiedBy;
            $ownerTransaction->verified_at = now();
            $ownerTransaction->verification_note = trim((string) $verificationNote)
                ?: $ownerTransaction->verification_note;
            $ownerTransaction->save();

            DB::table('treasury_audit_logs')->insert([
                'user_id' => $verifiedBy,
                'action' => 'treasury.owner_transaction.verified_via_bank_deposit',
                'auditable_type' => TreasuryOwnerTransaction::class,
                'auditable_id' => $ownerTransaction->id,
                'reference' => $ownerTransaction->reference,
                'old_values' => json_encode([
                    'status' => 'pending',
                    'journal_entry_id' => null,
                ]),
                'new_values' => json_encode([
                    'status' => 'verified',
                    'journal_entry_id' => $journal->id,
                    'bank_deposit_id' => $deposit->id,
                    'verified_by' => $verifiedBy,
                ]),
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'created_at' => now(),
            ]);

            $bankTransaction->matched_journal_entry_id = $journal->id;
            $bankTransaction->matched_at = now();
            $bankTransaction->reconciliation_status = 'matched';
            $bankTransaction->save();

            $this->audit(
                'treasury.bank_deposit.verified_and_posted',
                $deposit,
                [
                    'verification_status' => 'pending',
                    'journal_entry_id' => null,
                ],
                [
                    'verification_status' => 'verified',
                    'journal_entry_id' => $journal->id,
                    'verified_by' => $verifiedBy,
                    'amount' => $amount,
                    'counter_account_code' => $counterAccount->account_code,
                ],
                $verifiedBy
            );

            return $journal->load('lines.account');
        }, 3);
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
                'bank_account',
                'The bank account must use an active individual debit-balance asset ledger under 1110.'
            );
        }

        return $ledger;
    }

    private function assertCounterAccount(
        ChartOfAccount $account,
        string $sourceType
    ): void {
        $allowedCodes = self::ALLOWED_ACCOUNTS[$sourceType] ?? [];

        if (
            !in_array($account->account_code, $allowedCodes, true) ||
            !$account->is_active ||
            $account->children()->exists()
        ) {
            $this->fail(
                'counter_account_id',
                'The counterpart account is not an eligible active posting account for the selected deposit source.'
            );
        }

        $expectedType = match ($sourceType) {
            'owner_loan' => 'liability',
            default => null,
        };

        $expectedNormalBalance = $expectedType === 'liability'
            ? 'credit'
            : null;

        if (
            $expectedType === null ||
            $account->account_type !== $expectedType ||
            $account->normal_balance !== $expectedNormalBalance
        ) {
            $this->fail(
                'counter_account_id',
                'The counterpart account type or normal balance does not match the selected source.'
            );
        }
    }

    private function assertEvidence(string $path): void
    {
        if (
            $path === '' ||
            strlen($path) > 500 ||
            !str_starts_with($path, 'treasury/bank-deposits/') ||
            str_contains($path, '..') ||
            !Storage::disk('local')->exists($path)
        ) {
            $this->fail(
                'evidence_path',
                'A valid privately stored bank deposit evidence file is required.'
            );
        }
    }

    private function normalizeDate(string $value): string
    {
        foreach (['!Y-m-d', '!Y-m-d H:i:s'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            $errors = \DateTimeImmutable::getLastErrors();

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
                    return $date->format('Y-m-d H:i:s');
                }
            }
        }

        $this->fail(
            'deposit_date',
            'Use a valid deposit date (YYYY-MM-DD) or date-time (YYYY-MM-DD HH:MM:SS).'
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
        TreasuryBankDeposit $deposit,
        ?array $oldValues,
        array $newValues,
        int $userId
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => TreasuryBankDeposit::class,
            'auditable_id' => $deposit->id,
            'reference' => 'BANK-DEPOSIT-' . $deposit->id,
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
