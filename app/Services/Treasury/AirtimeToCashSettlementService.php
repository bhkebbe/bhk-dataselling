<?php

namespace App\Services\Treasury;

use App\Models\AirtimeToCashTransaction;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\TreasuryAirtimeToCashSettlement;
use App\Models\TreasuryBankTransaction;
use App\Models\WalletTransaction;
use App\Services\Treasury\FinancialEventProcessor;
use App\Services\Treasury\JournalPostingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AirtimeToCashSettlementService
{
    private const EVENT_TYPE = 'airtime_to_cash.bank_settlement';

    public function __construct(
        private JournalPostingService $journalPostingService,
        private FinancialEventProcessor $financialEventProcessor
    ) {
    }

    /**
     * Register an incoming bank transfer against one successful
     * Airtime-to-Cash transaction.
     *
     * Registration does not post a journal.
     * Exact amount matches remain pending independent verification.
     * Amount mismatches are recorded for investigation.
     */
    public function registerBankTransfer(
        int $airtimeToCashTransactionId,
        int $bankTransactionId,
        int $recordedBy,
        ?string $evidencePath = null,
        ?string $note = null
    ): TreasuryAirtimeToCashSettlement {
        if ($recordedBy <= 0) {
            throw ValidationException::withMessages([
                'recorded_by' => 'A valid recording administrator is required.',
            ]);
        }

        if (
            !$evidencePath ||
            strlen($evidencePath) > 500 ||
            !str_starts_with($evidencePath, 'treasury/airtime-to-cash-settlements/') ||
            str_contains($evidencePath, '..') ||
            !Storage::disk('local')->exists($evidencePath)
        ) {
            throw ValidationException::withMessages([
                'evidence_path' => 'A valid privately stored bank-transfer evidence file is required.',
            ]);
        }

        return DB::transaction(function () use (
            $airtimeToCashTransactionId,
            $bankTransactionId,
            $recordedBy,
            $evidencePath,
            $note
        ) {
            $source = AirtimeToCashTransaction::query()
                ->lockForUpdate()
                ->findOrFail($airtimeToCashTransactionId);

            if (strtolower((string) $source->status) !== 'successful') {
                throw ValidationException::withMessages([
                    'transaction' => 'Only successful Airtime-to-Cash transactions can be settled.',
                ]);
            }

            if (!$source->wallet_transaction_id) {
                throw ValidationException::withMessages([
                    'transaction' => 'The Airtime-to-Cash wallet credit has not been recorded.',
                ]);
            }

            $walletCredit = WalletTransaction::query()
                ->lockForUpdate()
                ->findOrFail($source->wallet_transaction_id);

            $expectedWalletReference = 'ATC-CREDIT-' . $source->reference;

            if (
                strtolower((string) $walletCredit->type) !== 'credit' ||
                strtolower((string) $walletCredit->category) !== 'airtime_to_cash' ||
                strtolower((string) $walletCredit->status) !== 'successful' ||
                (int) $walletCredit->user_id !== (int) $source->user_id ||
                (string) $walletCredit->external_reference !== $expectedWalletReference
            ) {
                throw ValidationException::withMessages([
                    'wallet_transaction' => 'The linked wallet credit failed Airtime-to-Cash validation.',
                ]);
            }

            $expectedAmount = $this->money($source->cash_amount);
            $walletAmount = $this->money($walletCredit->amount);

            if ($expectedAmount !== $walletAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'The Airtime-to-Cash cash amount does not match its wallet credit.',
                ]);
            }

            $this->assertWalletCreditJournal($source, $walletCredit);

            if (
                TreasuryAirtimeToCashSettlement::query()
                    ->where('airtime_to_cash_transaction_id', $source->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'settlement' => 'A bank settlement record already exists for this conversion.',
                ]);
            }

            $bankTransaction = TreasuryBankTransaction::query()
                ->lockForUpdate()
                ->findOrFail($bankTransactionId);

            $bankTransaction->load('bankAccount');

            if (
                !$bankTransaction->bankAccount ||
                !$bankTransaction->bankAccount->is_active ||
                strtoupper((string) $bankTransaction->bankAccount->currency) !== 'NGN'
            ) {
                throw ValidationException::withMessages([
                    'bank_account' => 'The bank transaction must belong to an active registered NGN company bank account.',
                ]);
            }

            if (strtolower((string) $bankTransaction->transaction_type) !== 'credit') {
                throw ValidationException::withMessages([
                    'bank_transaction' => 'Only incoming bank credit transactions can settle Airtime-to-Cash.',
                ]);
            }

            if (strtoupper((string) $bankTransaction->currency) !== 'NGN') {
                throw ValidationException::withMessages([
                    'currency' => 'Only NGN bank transactions are supported for this settlement.',
                ]);
            }

            if (
                $bankTransaction->matched_journal_entry_id !== null ||
                strtolower((string) $bankTransaction->reconciliation_status) !== 'unmatched'
            ) {
                throw ValidationException::withMessages([
                    'bank_transaction' => 'This bank transaction is not available for settlement matching.',
                ]);
            }

            $receivedAmount = $this->money($bankTransaction->amount);

            $status = $expectedAmount === $receivedAmount
                ? 'pending'
                : 'mismatch';

            $settlement = TreasuryAirtimeToCashSettlement::create([
                'settlement_reference' => 'ATC-SETTLEMENT-' . $source->id,
                'airtime_to_cash_transaction_id' => $source->id,
                'bank_transaction_id' => $bankTransaction->id,
                'expected_amount' => $expectedAmount,
                'received_amount' => $receivedAmount,
                'currency' => 'NGN',
                'status' => $status,
                'evidence_path' => $evidencePath,
                'verification_note' => $note,
                'recorded_by' => $recordedBy,
            ]);

            $this->audit(
                'airtime_to_cash_settlement.registered',
                $settlement,
                null,
                [
                    'settlement_reference' => $settlement->settlement_reference,
                    'airtime_to_cash_transaction_id' => $source->id,
                    'bank_transaction_id' => $bankTransaction->id,
                    'expected_amount' => $expectedAmount,
                    'received_amount' => $receivedAmount,
                    'status' => $status,
                ],
                $recordedBy
            );

            return $settlement->load([
                'airtimeToCashTransaction',
                'bankTransaction',
                'recorder',
            ]);
        });
    }

    /**
     * Independently verify and post an exact bank settlement.
     *
     * Journal:
     * Dr 1110 Company Bank
     * Cr 1140 Airtime-to-Cash Settlement Receivable
     */
    public function verifyAndPost(
        int $settlementId,
        int $verifiedBy,
        ?string $verificationNote = null
    ): JournalEntry {
        if ($verifiedBy <= 0) {
            throw ValidationException::withMessages([
                'verified_by' => 'A valid verifying administrator is required.',
            ]);
        }

        return DB::transaction(function () use (
            $settlementId,
            $verifiedBy,
            $verificationNote
        ) {
            $settlement = TreasuryAirtimeToCashSettlement::query()
                ->lockForUpdate()
                ->findOrFail($settlementId);

            // Idempotency: never post the same settlement twice.
            if ($settlement->journal_entry_id) {
                $existingJournal = JournalEntry::query()
                    ->with('lines')
                    ->find($settlement->journal_entry_id);

                if (
                    $settlement->status === 'verified' &&
                    $existingJournal &&
                    $existingJournal->status === 'posted'
                ) {
                    return $existingJournal;
                }

                throw new RuntimeException(
                    'Settlement has a journal reference but is not in a consistent verified state.'
                );
            }

            if ($settlement->status !== 'pending') {
                throw ValidationException::withMessages([
                    'settlement' => 'Only exact-match pending settlements can be verified. Mismatches require investigation.',
                ]);
            }

            // Evidence must still exist in private storage before any journal can post.
            $evidencePath = (string) $settlement->evidence_path;

            if (
                $evidencePath === '' ||
                !str_starts_with($evidencePath, 'treasury/airtime-to-cash-settlements/') ||
            str_contains($evidencePath, '..') ||
                !Storage::disk('local')->exists($evidencePath)
            ) {
                throw ValidationException::withMessages([
                    'evidence' => 'The bank-transfer evidence is missing or unavailable. No journal was posted.',
                ]);
            }

            // Enforce independent recording and verification.
            if ((int) $settlement->recorded_by === $verifiedBy) {
                throw ValidationException::withMessages([
                    'verified_by' => 'The administrator who recorded this settlement cannot verify it.',
                ]);
            }

            $source = AirtimeToCashTransaction::query()
                ->lockForUpdate()
                ->findOrFail($settlement->airtime_to_cash_transaction_id);

            if (
                strtolower((string) $source->status) !== 'successful' ||
                !$source->wallet_transaction_id
            ) {
                throw ValidationException::withMessages([
                    'transaction' => 'The original Airtime-to-Cash transaction is no longer eligible for settlement.',
                ]);
            }

            $walletCredit = WalletTransaction::query()
                ->lockForUpdate()
                ->findOrFail($source->wallet_transaction_id);

            $expectedWalletReference = 'ATC-CREDIT-' . $source->reference;

            if (
                strtolower((string) $walletCredit->type) !== 'credit' ||
                strtolower((string) $walletCredit->category) !== 'airtime_to_cash' ||
                strtolower((string) $walletCredit->status) !== 'successful' ||
                (int) $walletCredit->user_id !== (int) $source->user_id ||
                (string) $walletCredit->external_reference !== $expectedWalletReference
            ) {
                throw ValidationException::withMessages([
                    'wallet_transaction' => 'The original wallet credit failed verification.',
                ]);
            }

            $bankTransaction = TreasuryBankTransaction::query()
                ->lockForUpdate()
                ->findOrFail($settlement->bank_transaction_id);

            $bankTransaction->load('bankAccount.chartOfAccount');

            $bankAccount = $bankTransaction->bankAccount;
            $bankLedger = $bankAccount?->chartOfAccount;
            $companyBankParent = ChartOfAccount::query()
                ->where('account_code', '1110')
                ->first();

            if (
                !$bankAccount ||
                !$bankAccount->is_active ||
                strtoupper((string) $bankAccount->currency) !== 'NGN' ||
                !$bankLedger ||
                !$companyBankParent ||
                (int) $bankLedger->parent_id !== (int) $companyBankParent->id ||
                $bankLedger->account_type !== 'asset' ||
                $bankLedger->normal_balance !== 'debit' ||
                !$bankLedger->is_active ||
                $bankLedger->children()->exists()
            ) {
                throw ValidationException::withMessages([
                    'bank_account' => 'The selected bank account does not have a valid active individual ledger account under 1110.',
                ]);
            }

            $expectedAmount = $this->money($source->cash_amount);
            $walletAmount = $this->money($walletCredit->amount);
            $settlementExpected = $this->money($settlement->expected_amount);
            $settlementReceived = $this->money($settlement->received_amount);
            $bankAmount = $this->money($bankTransaction->amount);

            if (
                $expectedAmount !== $walletAmount ||
                $expectedAmount !== $settlementExpected ||
                $expectedAmount !== $settlementReceived ||
                $expectedAmount !== $bankAmount
            ) {
                throw ValidationException::withMessages([
                    'amount' => 'Settlement amounts no longer match exactly. No journal was posted.',
                ]);
            }

            if (
                strtoupper((string) $settlement->currency) !== 'NGN' ||
                strtoupper((string) $bankTransaction->currency) !== 'NGN' ||
                strtolower((string) $bankTransaction->transaction_type) !== 'credit'
            ) {
                throw ValidationException::withMessages([
                    'bank_transaction' => 'The bank transaction is not a valid NGN incoming credit.',
                ]);
            }

            if (
                $bankTransaction->matched_journal_entry_id !== null ||
                strtolower((string) $bankTransaction->reconciliation_status) !== 'unmatched'
            ) {
                throw ValidationException::withMessages([
                    'bank_transaction' => 'The bank transaction has already been matched or is unavailable.',
                ]);
            }

            $this->assertWalletCreditJournal($source, $walletCredit);

            $amount = $expectedAmount;
            $transactionDate = $bankTransaction->transaction_date->format('Y-m-d H:i:s');

            $journal = $this->financialEventProcessor->process(
                self::EVENT_TYPE,
                'ATC-BANK-SETTLEMENT-' . $settlement->id,
                TreasuryAirtimeToCashSettlement::class,
                $settlement->id,
                function () use (
                    $settlement,
                    $bankTransaction,
                    $verifiedBy,
                    $amount,
                    $transactionDate,
                    $bankLedger
                ) {
                    return $this->journalPostingService->post(
                        [
                            'entry_number' => 'ATC-SETTLE-' . $settlement->id,
                            'reference' => 'ATC-BANK-SETTLE-' . $settlement->id,
                            'event_type' => self::EVENT_TYPE,
                            'source_type' => TreasuryAirtimeToCashSettlement::class,
                            'source_id' => $settlement->id,
                            'description' => 'Verified individual Airtime-to-Cash provider bank settlement',
                            'transaction_date' => $transactionDate,
                            'currency' => 'NGN',
                        ],
                        [
                            [
                                'account_code' => $bankLedger->account_code,
                                'debit' => $amount,
                                'credit' => '0.00',
                                'description' => 'Incoming provider bank settlement',
                            ],
                            [
                                'account_code' => '1140',
                                'debit' => '0.00',
                                'credit' => $amount,
                                'description' => 'Clear Airtime-to-Cash settlement receivable',
                            ],
                        ],
                        $verifiedBy
                    );
                }
            );

            if (!$journal instanceof JournalEntry || !$journal->exists) {
                throw new RuntimeException('The settlement journal was not successfully posted.');
            }

            $settlement->status = 'verified';
            $settlement->verified_by = $verifiedBy;
            $settlement->verified_at = now();
            $settlement->verification_note = $verificationNote;
            $settlement->journal_entry_id = $journal->id;
            $settlement->save();

            $bankTransaction->matched_journal_entry_id = $journal->id;
            $bankTransaction->matched_at = now();
            $bankTransaction->reconciliation_status = 'matched';
            $bankTransaction->save();

            $this->audit(
                'airtime_to_cash_settlement.verified_and_posted',
                $settlement,
                [
                    'status' => 'pending',
                    'journal_entry_id' => null,
                ],
                [
                    'status' => 'verified',
                    'journal_entry_id' => $journal->id,
                    'verified_by' => $verifiedBy,
                    'amount' => $amount,
                ],
                $verifiedBy
            );

            return $journal->load('lines');
        });
    }


    /**
     * Verify the complete original wallet-credit journal.
     * Required posting: Dr 1140 / Cr 2100 (customer) or 2110 (agent).
     */
    private function assertWalletCreditJournal(
        AirtimeToCashTransaction $source,
        WalletTransaction $walletCredit
    ): JournalEntry {
        $user = $source->user;
        $role = strtolower((string) ($user?->role));

        if (!$user || !in_array($role, ['customer', 'user', 'agent'], true)) {
            throw ValidationException::withMessages([
                'journal' => 'The Airtime-to-Cash wallet owner role cannot be verified.',
            ]);
        }

        $liabilityCode = $role === 'agent' ? '2110' : '2100';
        $amount = $this->money($source->cash_amount);

        if ($amount !== $this->money($walletCredit->amount)) {
            throw ValidationException::withMessages([
                'journal' => 'The wallet-credit amount no longer matches the conversion amount.',
            ]);
        }

        $journal = JournalEntry::query()
            ->with('lines.account')
            ->where('event_type', 'airtime_to_cash.wallet_credit')
            ->where('source_type', AirtimeToCashTransaction::class)
            ->where('source_id', $source->id)
            ->where('status', 'posted')
            ->first();

        if (
            !$journal ||
            $journal->entry_number !== 'ATC-CREDIT-' . $source->id ||
            $journal->reference !== 'ATC-WALLET-CREDIT-' . $source->id ||
            strtoupper((string) $journal->currency) !== 'NGN' ||
            $journal->lines->count() !== 2
        ) {
            throw ValidationException::withMessages([
                'journal' => 'The original Airtime-to-Cash wallet-credit journal is missing or structurally invalid.',
            ]);
        }

        $debitLine = $journal->lines->first(
            fn ($line) => $line->account?->account_code === '1140'
        );

        $creditLine = $journal->lines->first(
            fn ($line) => $line->account?->account_code === $liabilityCode
        );

        if (
            !$debitLine ||
            !$creditLine ||
            $this->money($debitLine->debit) !== $amount ||
            $this->money($debitLine->credit) !== '0.00' ||
            $this->money($creditLine->debit) !== '0.00' ||
            $this->money($creditLine->credit) !== $amount
        ) {
            throw ValidationException::withMessages([
                'journal' => 'The original wallet-credit journal does not contain the required receivable and wallet-liability entries.',
            ]);
        }

        return $journal;
    }

    /**
     * Normalize an amount without using floating-point arithmetic.
     */
    private function money(mixed $amount): string
    {
        $value = trim((string) $amount);

        if (!preg_match('/^\d{1,18}(?:\.\d{1,2})?$/', $value)) {
            throw ValidationException::withMessages([
                'amount' => 'Invalid monetary amount.',
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '00');

        return $whole . '.' . str_pad($fraction, 2, '0');
    }

    /**
     * Record an immutable audit event.
     */
    private function audit(
        string $action,
        TreasuryAirtimeToCashSettlement $settlement,
        ?array $oldValues,
        array $newValues,
        int $userId
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => TreasuryAirtimeToCashSettlement::class,
            'auditable_id' => $settlement->id,
            'reference' => $settlement->settlement_reference,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => json_encode($newValues),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
