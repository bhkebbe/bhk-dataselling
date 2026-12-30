<?php

namespace App\Services\Treasury;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\TreasuryBankAccount;
use App\Models\TreasuryOutboundTransfer;
use App\Models\TreasuryOutboundTransferEvent;
use App\Models\TreasuryTransferBeneficiary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class OutboundTransferService
{
    private const EVENT_TYPE = 'treasury.outbound_transfer';

    public function __construct(
        private JournalPostingService $journalPostingService,
        private FinancialEventProcessor $financialEventProcessor
    ) {
    }

    /**
     * Create a draft. No accounting entry or payment is created.
     */
    public function createDraft(array $data, int $actorId): TreasuryOutboundTransfer
    {
        $this->assertActor($actorId);

        $amount = $this->money($data['amount'] ?? null);
        $fee = $this->money($data['fee_amount'] ?? '0', true);

        $purpose = trim((string) ($data['purpose_category'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));

        if ($purpose === '' || strlen($purpose) > 100) {
            $this->fail('purpose_category', 'Enter a valid transfer purpose.');
        }

        if ($description === '' || strlen($description) > 5000) {
            $this->fail('description', 'Enter a transfer description of at most 5,000 characters.');
        }

        if (($data['execution_method'] ?? 'manual') !== 'manual') {
            $this->fail('execution_method', 'Only manual transfers are currently enabled.');
        }

        return DB::transaction(function () use (
            $data,
            $actorId,
            $amount,
            $fee,
            $purpose,
            $description
        ) {
            $source = TreasuryBankAccount::query()
                ->lockForUpdate()
                ->findOrFail((int) ($data['source_bank_account_id'] ?? 0));

            if (
                !$source->is_active ||
                strtoupper((string) $source->currency) !== 'NGN'
            ) {
                $this->fail('source_bank_account_id', 'Select an active NGN company bank account.');
            }

            $sourceLedger = $this->assertBankLedger($source);

            $beneficiary = TreasuryTransferBeneficiary::query()
                ->lockForUpdate()
                ->findOrFail((int) ($data['beneficiary_id'] ?? 0));

            if (
                !$beneficiary->is_active ||
                $beneficiary->verification_status !== 'verified' ||
                strtoupper((string) $beneficiary->currency) !== 'NGN'
            ) {
                $this->fail('beneficiary_id', 'The beneficiary must be active, verified and NGN-denominated.');
            }

            $counterpart = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail((int) ($data['counterpart_chart_account_id'] ?? 0));

            $this->assertPostingAccount($counterpart);

            if ((int) $counterpart->id === (int) $sourceLedger->id) {
                $this->fail('counterpart_chart_account_id', 'The counterpart cannot be the source bank ledger.');
            }

            $snapshot = [
                'recipient_type' => $beneficiary->recipient_type,
                'beneficiary_name' => $beneficiary->beneficiary_name,
                'institution_name' => $beneficiary->institution_name,
                'account_number' => $beneficiary->account_number_encrypted,
                'account_number_last4' => $beneficiary->account_number_last4,
                'bank_code' => $beneficiary->bank_code,
                'wallet_provider' => $beneficiary->wallet_provider,
                'wallet_identifier' => $beneficiary->wallet_identifier_encrypted,
                'wallet_identifier_last4' => $beneficiary->wallet_identifier_last4,
                'currency' => $beneficiary->currency,
            ];

            $uuid = (string) Str::uuid();

            $transfer = TreasuryOutboundTransfer::create([
                'reference' => 'TRF-' . now()->format('Ymd') . '-' . strtoupper(Str::random(10)),
                'source_bank_account_id' => $source->id,
                'beneficiary_id' => $beneficiary->id,
                'beneficiary_snapshot' => $snapshot,
                'amount' => $amount,
                'fee_amount' => $fee,
                'currency' => 'NGN',
                'purpose_category' => $purpose,
                'description' => $description,
                'counterpart_chart_account_id' => $counterpart->id,
                'execution_method' => TreasuryOutboundTransfer::METHOD_MANUAL,
                'status' => TreasuryOutboundTransfer::STATUS_DRAFT,
                'idempotency_key' => 'treasury-transfer-' . $uuid,
                'created_by' => $actorId,
                'transfer_date' => now(),
            ]);

            $this->recordEvent(
                $transfer,
                'transfer.created',
                null,
                $transfer->status,
                'Outbound transfer draft created.',
                $actorId,
                [
                    'amount' => $amount,
                    'fee_amount' => $fee,
                    'currency' => 'NGN',
                    'execution_method' => 'manual',
                ]
            );

            $this->audit(
                $transfer,
                'treasury.outbound_transfer.created',
                null,
                [
                    'reference' => $transfer->reference,
                    'amount' => $amount,
                    'fee_amount' => $fee,
                    'status' => $transfer->status,
                    'beneficiary_id' => $beneficiary->id,
                    'source_bank_account_id' => $source->id,
                ],
                $actorId
            );

            return $transfer->fresh([
                'sourceBankAccount',
                'beneficiary',
                'counterpartChartAccount',
            ]);
        }, 3);
    }

    /**
     * Submit a draft for approval.
     */
    public function submitForApproval(
        int $transferId,
        int $actorId
    ): TreasuryOutboundTransfer {
        return $this->changeStatus(
            $transferId,
            $actorId,
            TreasuryOutboundTransfer::STATUS_DRAFT,
            TreasuryOutboundTransfer::STATUS_PENDING_APPROVAL,
            'transfer.submitted',
            'Outbound transfer submitted for approval.'
        );
    }

    /**
     * Approve a transfer. Single-administrator approval is supported.
     */
    public function approve(
        int $transferId,
        int $actorId
    ): TreasuryOutboundTransfer {
        $this->assertActor($actorId);

        return DB::transaction(function () use ($transferId, $actorId) {
            $transfer = TreasuryOutboundTransfer::query()
                ->lockForUpdate()
                ->findOrFail($transferId);

            if ($transfer->status !== TreasuryOutboundTransfer::STATUS_PENDING_APPROVAL) {
                $this->fail('transfer', 'Only transfers awaiting approval can be approved.');
            }

            $oldStatus = $transfer->status;

            $transfer->forceFill([
                'status' => TreasuryOutboundTransfer::STATUS_APPROVED,
                'approved_by' => $actorId,
                'approved_at' => now(),
            ])->save();

            $this->recordEvent(
                $transfer,
                'transfer.approved',
                $oldStatus,
                $transfer->status,
                'Outbound transfer approved.',
                $actorId
            );

            $this->audit(
                $transfer,
                'treasury.outbound_transfer.approved',
                ['status' => $oldStatus],
                [
                    'status' => $transfer->status,
                    'approved_by' => $actorId,
                ],
                $actorId
            );

            return $transfer->fresh();
        }, 3);
    }

    /**
     * Record that the administrator has made the manual payment.
     * This does not post accounting entries.
     */
    public function recordManualInitiation(
        int $transferId,
        int $actorId,
        string $paymentReference,
        string $evidencePath
    ): TreasuryOutboundTransfer {
        $this->assertActor($actorId);
        $this->assertEvidence($evidencePath);

        $paymentReference = trim($paymentReference);

        if ($paymentReference === '' || strlen($paymentReference) > 150) {
            $this->fail('payment_reference', 'A valid bank or wallet payment reference is required.');
        }

        return DB::transaction(function () use (
            $transferId,
            $actorId,
            $paymentReference,
            $evidencePath
        ) {
            $transfer = TreasuryOutboundTransfer::query()
                ->lockForUpdate()
                ->findOrFail($transferId);

            if (
                $transfer->status !== TreasuryOutboundTransfer::STATUS_APPROVED ||
                $transfer->execution_method !== TreasuryOutboundTransfer::METHOD_MANUAL
            ) {
                $this->fail('transfer', 'Only approved manual transfers can be recorded as initiated.');
            }

            $oldStatus = $transfer->status;

            $transfer->forceFill([
                'status' => TreasuryOutboundTransfer::STATUS_AWAITING_CONFIRMATION,
                'payment_reference' => $paymentReference,
                'evidence_path' => $evidencePath,
                'initiated_by' => $actorId,
                'initiated_at' => now(),
            ])->save();

            $this->recordEvent(
                $transfer,
                'transfer.manual_payment_recorded',
                $oldStatus,
                $transfer->status,
                'Manual payment recorded; awaiting verification.',
                $actorId,
                ['payment_reference' => $paymentReference]
            );

            $this->audit(
                $transfer,
                'treasury.outbound_transfer.manual_payment_recorded',
                ['status' => $oldStatus],
                [
                    'status' => $transfer->status,
                    'payment_reference' => $paymentReference,
                    'initiated_by' => $actorId,
                ],
                $actorId
            );

            return $transfer->fresh();
        }, 3);
    }

    /**
     * Verify a manual payment and post its balanced accounting journal.
     *
     * This operation does not initiate a payment or create a bank statement row.
     */
    public function verifyManualTransfer(
        int $transferId,
        int $actorId,
        ?string $verificationNote = null
    ): JournalEntry {
        $this->assertActor($actorId);

        $postingStarted = false;
        $eventReference = 'OUTBOUND-TRANSFER-' . $transferId;

        try {
            return DB::transaction(function () use (
                $transferId,
                $actorId,
                $verificationNote,
                &$postingStarted,
                $eventReference
            ) {
                $transfer = TreasuryOutboundTransfer::query()
                    ->lockForUpdate()
                    ->findOrFail($transferId);

                if ($transfer->journal_entry_id !== null) {
                    $existing = JournalEntry::query()
                        ->with('lines.account')
                        ->find($transfer->journal_entry_id);

                    if (
                        $transfer->status === TreasuryOutboundTransfer::STATUS_SUCCESSFUL &&
                        $existing &&
                        $existing->status === 'posted'
                    ) {
                        return $existing;
                    }

                    throw new RuntimeException(
                        'Transfer journal reference exists but its accounting state is inconsistent.'
                    );
                }

                if (
                    $transfer->status !== TreasuryOutboundTransfer::STATUS_AWAITING_CONFIRMATION ||
                    $transfer->execution_method !== TreasuryOutboundTransfer::METHOD_MANUAL
                ) {
                    $this->fail('transfer', 'Only manual transfers awaiting confirmation can be verified.');
                }

                $this->assertEvidence((string) $transfer->evidence_path);

                $source = TreasuryBankAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($transfer->source_bank_account_id);

                if (
                    !$source->is_active ||
                    strtoupper((string) $source->currency) !== 'NGN'
                ) {
                    $this->fail('source_bank_account_id', 'The source bank account is no longer active and eligible.');
                }

                $sourceLedger = $this->assertBankLedger($source);

                $counterpart = ChartOfAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($transfer->counterpart_chart_account_id);

                $this->assertPostingAccount($counterpart);

                if ((int) $counterpart->id === (int) $sourceLedger->id) {
                    $this->fail('counterpart_chart_account_id', 'The counterpart cannot be the source bank ledger.');
                }

                $amount = $this->money($transfer->amount);
                $fee = $this->money($transfer->fee_amount, true);
                $totalDebit = $this->addMoney($amount, $fee);

                $lines = [
                    [
                        'chart_of_account_id' => $counterpart->id,
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $sourceLedger->id,
                        'debit' => '0.00',
                        'credit' => $totalDebit,
                    ],
                ];

                if ((float) $fee > 0) {
                    $feeAccount = ChartOfAccount::query()
                        ->lockForUpdate()
                        ->where('account_code', '6100')
                        ->first();

                    if (!$feeAccount) {
                        $this->fail('fee_amount', 'The bank charges ledger 6100 was not found.');
                    }

                    $this->assertPostingAccount($feeAccount);

                    if ((int) $feeAccount->id === (int) $sourceLedger->id) {
                        $this->fail('fee_amount', 'The bank charges ledger cannot be the source bank ledger.');
                    }

                    $lines[] = [
                        'chart_of_account_id' => $feeAccount->id,
                        'debit' => $fee,
                        'credit' => '0.00',
                    ];
                }

                $postingStarted = true;

                $journal = $this->financialEventProcessor->process(
                    self::EVENT_TYPE,
                    $eventReference,
                    TreasuryOutboundTransfer::class,
                    $transfer->id,
                    function () use ($transfer, $lines, $actorId) {
                        return $this->journalPostingService->post(
                            [
                                'entry_number' => 'TRF-OUT-' . $transfer->id,
                                'reference' => 'OUTBOUND-TRANSFER-' . $transfer->id,
                                'event_type' => self::EVENT_TYPE,
                                'source_type' => TreasuryOutboundTransfer::class,
                                'source_id' => $transfer->id,
                                'description' => 'Verified outbound treasury transfer: ' . $transfer->reference,
                                'transaction_date' => now()->format('Y-m-d H:i:s'),
                                'currency' => 'NGN',
                            ],
                            $lines,
                            $actorId
                        );
                    }
                );

                if (!$journal instanceof JournalEntry || !$journal->exists || $journal->status !== 'posted') {
                    throw new RuntimeException('The outbound transfer journal was not successfully posted.');
                }

                $oldStatus = $transfer->status;

                $transfer->forceFill([
                    'status' => TreasuryOutboundTransfer::STATUS_SUCCESSFUL,
                    'verified_by' => $actorId,
                    'verified_at' => now(),
                    'completed_at' => now(),
                    'journal_entry_id' => $journal->id,
                ])->save();

                $this->recordEvent(
                    $transfer,
                    'transfer.verified_and_posted',
                    $oldStatus,
                    $transfer->status,
                    'Manual payment verified and accounting journal posted.',
                    $actorId,
                    [
                        'journal_entry_id' => $journal->id,
                        'amount' => $amount,
                        'fee_amount' => $fee,
                        'verification_note' => $verificationNote,
                    ]
                );

                $this->audit(
                    $transfer,
                    'treasury.outbound_transfer.verified_and_posted',
                    [
                        'status' => $oldStatus,
                        'journal_entry_id' => null,
                    ],
                    [
                        'status' => $transfer->status,
                        'journal_entry_id' => $journal->id,
                        'verified_by' => $actorId,
                        'amount' => $amount,
                        'fee_amount' => $fee,
                    ],
                    $actorId
                );

                return $journal->load('lines.account');
            }, 3);
        } catch (Throwable $exception) {
            if ($postingStarted) {
                $this->financialEventProcessor->recordFailure(
                    self::EVENT_TYPE,
                    $eventReference,
                    TreasuryOutboundTransfer::class,
                    $transferId,
                    $exception
                );
            }

            throw $exception;
        }
    }

    /**
     * Cancel a draft, submitted or approved transfer.
     * A transfer with a recorded payment cannot be cancelled here.
     */
    public function cancel(
        int $transferId,
        int $actorId,
        string $reason
    ): TreasuryOutboundTransfer {
        $this->assertActor($actorId);

        $reason = trim($reason);

        if ($reason === '' || strlen($reason) > 1000) {
            $this->fail('reason', 'Provide a cancellation reason of at most 1,000 characters.');
        }

        return DB::transaction(function () use ($transferId, $actorId, $reason) {
            $transfer = TreasuryOutboundTransfer::query()
                ->lockForUpdate()
                ->findOrFail($transferId);

            $allowed = [
                TreasuryOutboundTransfer::STATUS_DRAFT,
                TreasuryOutboundTransfer::STATUS_PENDING_APPROVAL,
                TreasuryOutboundTransfer::STATUS_APPROVED,
            ];

            if (!in_array($transfer->status, $allowed, true)) {
                $this->fail('transfer', 'This transfer cannot be cancelled in its current state.');
            }

            $oldStatus = $transfer->status;

            $transfer->forceFill([
                'status' => TreasuryOutboundTransfer::STATUS_CANCELLED,
                'failure_reason' => $reason,
            ])->save();

            $this->recordEvent(
                $transfer,
                'transfer.cancelled',
                $oldStatus,
                $transfer->status,
                $reason,
                $actorId
            );

            $this->audit(
                $transfer,
                'treasury.outbound_transfer.cancelled',
                ['status' => $oldStatus],
                ['status' => $transfer->status, 'reason' => $reason],
                $actorId
            );

            return $transfer->fresh();
        }, 3);
    }

    /**
     * Mark a payment as uncertain. Never automatically retry it.
     */
    public function markUncertain(
        int $transferId,
        int $actorId,
        string $reason
    ): TreasuryOutboundTransfer {
        $this->assertActor($actorId);

        $reason = trim($reason);

        if ($reason === '' || strlen($reason) > 1000) {
            $this->fail('reason', 'Provide a reason for the uncertain payment status.');
        }

        return DB::transaction(function () use ($transferId, $actorId, $reason) {
            $transfer = TreasuryOutboundTransfer::query()
                ->lockForUpdate()
                ->findOrFail($transferId);

            if ($transfer->status !== TreasuryOutboundTransfer::STATUS_AWAITING_CONFIRMATION) {
                $this->fail('transfer', 'Only transfers awaiting confirmation can be marked uncertain.');
            }

            $oldStatus = $transfer->status;

            $transfer->forceFill([
                'status' => TreasuryOutboundTransfer::STATUS_UNCERTAIN,
                'failure_reason' => $reason,
            ])->save();

            $this->recordEvent(
                $transfer,
                'transfer.marked_uncertain',
                $oldStatus,
                $transfer->status,
                $reason,
                $actorId
            );

            $this->audit(
                $transfer,
                'treasury.outbound_transfer.marked_uncertain',
                ['status' => $oldStatus],
                ['status' => $transfer->status, 'reason' => $reason],
                $actorId
            );

            return $transfer->fresh();
        }, 3);
    }

    private function changeStatus(
        int $transferId,
        int $actorId,
        string $expected,
        string $newStatus,
        string $eventType,
        string $description
    ): TreasuryOutboundTransfer {
        $this->assertActor($actorId);

        return DB::transaction(function () use (
            $transferId,
            $actorId,
            $expected,
            $newStatus,
            $eventType,
            $description
        ) {
            $transfer = TreasuryOutboundTransfer::query()
                ->lockForUpdate()
                ->findOrFail($transferId);

            if ($transfer->status !== $expected) {
                $this->fail('transfer', 'This transfer is not in the required state for this action.');
            }

            $oldStatus = $transfer->status;
            $transfer->forceFill(['status' => $newStatus])->save();

            $this->recordEvent(
                $transfer,
                $eventType,
                $oldStatus,
                $newStatus,
                $description,
                $actorId
            );

            $this->audit(
                $transfer,
                'treasury.outbound_transfer.' . str_replace('transfer.', '', $eventType),
                ['status' => $oldStatus],
                ['status' => $newStatus],
                $actorId
            );

            return $transfer->fresh();
        }, 3);
    }

    private function assertBankLedger(TreasuryBankAccount $bank): ChartOfAccount
    {
        $bank->load('chartOfAccount');
        $ledger = $bank->chartOfAccount;

        $parent = ChartOfAccount::query()
            ->where('account_code', '1110')
            ->first();

        if (
            !$parent ||
            !$parent->is_active ||
            !$ledger ||
            (int) $ledger->parent_id !== (int) $parent->id ||
            $ledger->account_type !== 'asset' ||
            $ledger->normal_balance !== 'debit' ||
            !$ledger->is_active ||
            $ledger->children()->exists()
        ) {
            $this->fail('source_bank_account_id', 'The source bank must use an active individual debit-balance asset ledger under 1110.');
        }

        return $ledger;
    }

    private function assertPostingAccount(ChartOfAccount $account): void
    {
        if (!$account->is_active || $account->children()->exists()) {
            $this->fail('counterpart_chart_account_id', 'Select an active posting-level chart-of-account record.');
        }
    }

    private function assertEvidence(string $path): void
    {
        if (
            $path === '' ||
            strlen($path) > 500 ||
            !str_starts_with($path, 'treasury/outbound-transfers/') ||
            str_contains($path, '..') ||
            !Storage::disk('local')->exists($path)
        ) {
            $this->fail('evidence_path', 'A valid privately stored transfer evidence file is required.');
        }
    }

    private function recordEvent(
        TreasuryOutboundTransfer $transfer,
        string $eventType,
        ?string $previousStatus,
        ?string $newStatus,
        string $description,
        int $actorId,
        array $metadata = []
    ): void {
        TreasuryOutboundTransferEvent::create([
            'outbound_transfer_id' => $transfer->id,
            'event_type' => $eventType,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'description' => $description,
            'metadata' => $metadata,
            'actor_id' => $actorId,
            'occurred_at' => now(),
        ]);
    }

    private function audit(
        TreasuryOutboundTransfer $transfer,
        string $action,
        ?array $oldValues,
        array $newValues,
        int $actorId
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $actorId,
            'action' => $action,
            'auditable_type' => TreasuryOutboundTransfer::class,
            'auditable_id' => $transfer->id,
            'reference' => $transfer->reference,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => json_encode($newValues),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }

    private function assertActor(int $actorId): void
    {
        if ($actorId <= 0) {
            $this->fail('actor', 'A valid administrator is required for this action.');
        }
    }

    private function money(mixed $value, bool $allowZero = false): string
    {
        if (!is_string($value) && !is_int($value)) {
            $this->fail('amount', 'Amounts must be supplied as strings or integers.');
        }

        $value = trim((string) $value);

        if (!preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $value)) {
            $this->fail('amount', 'Enter a valid amount with at most two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '00');

        if (strlen($whole) > 15) {
            $this->fail('amount', 'The amount exceeds the supported limit.');
        }

        $normalized = $whole . '.' . str_pad($fraction, 2, '0');

        if (!$allowZero && (int) $whole === 0 && (int) $fraction === 0) {
            $this->fail('amount', 'The amount must be greater than zero.');
        }

        return $normalized;
    }

    private function addMoney(string $first, string $second): string
    {
        [$aWhole, $aFraction] = explode('.', $first);
        [$bWhole, $bFraction] = explode('.', $second);

        $minor = ((int) $aWhole * 100) + (int) $aFraction
            + ((int) $bWhole * 100) + (int) $bFraction;

        return intdiv($minor, 100) . '.' . str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
