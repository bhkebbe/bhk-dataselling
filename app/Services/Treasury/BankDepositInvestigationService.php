<?php

namespace App\Services\Treasury;

use App\Models\TreasuryBankDeposit;
use App\Models\TreasuryBankDepositInvestigation;
use App\Models\TreasuryBankDepositInvestigationEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankDepositInvestigationService
{
    public function open(
        int $depositId,
        int $userId,
        string $note,
        ?string $evidencePath = null,
        ?string $evidenceSha256 = null,
        array $metadata = []
    ): TreasuryBankDepositInvestigation {
        return DB::transaction(function () use (
            $depositId,
            $userId,
            $note,
            $evidencePath,
            $evidenceSha256,
            $metadata
        ) {
            $deposit = TreasuryBankDeposit::query()
                ->lockForUpdate()
                ->findOrFail($depositId);

            if ($deposit->verification_status !== 'mismatch') {
                throw ValidationException::withMessages([
                    'investigation' => 'Only deposits with an amount mismatch can be investigated.',
                ]);
            }

            $investigation = TreasuryBankDepositInvestigation::query()
                ->where('bank_deposit_id', $deposit->id)
                ->lockForUpdate()
                ->first();

            if ($investigation) {
                if ($investigation->status !== 'open') {
                    throw ValidationException::withMessages([
                        'investigation' => 'This investigation is no longer open for additional entries.',
                    ]);
                }
                if ((int) $investigation->opened_by !== $userId) {
                    throw ValidationException::withMessages([
                        "investigation" => "Only the administrator who opened this investigation can add entries.",
                    ]);
                }
            } else {
                $investigation = TreasuryBankDepositInvestigation::create([
                    'bank_deposit_id' => $deposit->id,
                    'status' => 'open',
                    'opened_by' => $userId,
                ]);

                $this->entry(
                    $investigation,
                    'opened',
                    'Investigation opened for a bank deposit amount mismatch.',
                    $userId
                );
            }

            $this->entry(
                $investigation,
                $evidencePath ? 'evidence_added' : 'note_added',
                $note,
                $userId,
                $evidencePath,
                $evidenceSha256,
                $metadata
            );

            $this->audit(
                $userId,
                'treasury.bank_deposit.investigation_entry_added',
                $investigation,
                [
                    'bank_deposit_id' => $deposit->id,
                    'evidence_attached' => $evidencePath !== null,
                ]
            );

            return $investigation->fresh(['entries', 'bankDeposit']);
        }, 3);
    }

    public function submitForReview(
        int $investigationId,
        int $userId,
        string $note
    ): TreasuryBankDepositInvestigation {
        return DB::transaction(function () use ($investigationId, $userId, $note) {
            $investigation = TreasuryBankDepositInvestigation::query()
                ->lockForUpdate()
                ->findOrFail($investigationId);

            if ($investigation->status !== 'open') {
                throw ValidationException::withMessages([
                    'investigation' => 'Only an open investigation can be submitted for review.',
                ]);
            }

            if ((int) $investigation->opened_by !== $userId) {
                throw ValidationException::withMessages([
                    'investigation' => 'Only the investigator who opened this case can submit it for review.',
                ]);
            }

            $investigation->update(['status' => 'submitted_for_review']);

            $this->entry(
                $investigation,
                'submitted_for_review',
                $note,
                $userId
            );

            $this->audit(
                $userId,
                'treasury.bank_deposit.investigation_submitted',
                $investigation,
                ['status' => 'submitted_for_review']
            );

            return $investigation->fresh(['entries', 'bankDeposit']);
        }, 3);
    }

    public function decide(
        int $investigationId,
        int $reviewerId,
        string $decision,
        string $note
    ): TreasuryBankDepositInvestigation {
        if (!in_array($decision, ['resolved', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'decision' => 'The selected investigation decision is invalid.',
            ]);
        }

        return DB::transaction(function () use (
            $investigationId,
            $reviewerId,
            $decision,
            $note
        ) {
            $investigation = TreasuryBankDepositInvestigation::query()
                ->lockForUpdate()
                ->findOrFail($investigationId);

            if ($investigation->status !== 'submitted_for_review') {
                throw ValidationException::withMessages([
                    'investigation' => 'Only investigations submitted for review can receive a decision.',
                ]);
            }

            if ((int) $investigation->opened_by === $reviewerId) {
                throw ValidationException::withMessages([
                    'investigation' => 'The investigator cannot independently review their own case.',
                ]);
            }

            $investigation->update([
                'status' => $decision,
                'decision' => $note,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            $this->entry(
                $investigation,
                $decision,
                $note,
                $reviewerId
            );

            $this->audit(
                $reviewerId,
                'treasury.bank_deposit.investigation_decided',
                $investigation,
                [
                    'decision' => $decision,
                    'bank_deposit_id' => $investigation->bank_deposit_id,
                ]
            );

            return $investigation->fresh(['entries', 'bankDeposit', 'reviewer']);
        }, 3);
    }

    private function entry(
        TreasuryBankDepositInvestigation $investigation,
        string $action,
        string $note,
        int $userId,
        ?string $evidencePath = null,
        ?string $evidenceSha256 = null,
        array $metadata = []
    ): void {
        TreasuryBankDepositInvestigationEntry::create([
            'investigation_id' => $investigation->id,
            'action' => $action,
            'note' => $note,
            'evidence_path' => $evidencePath,
            'evidence_sha256' => $evidenceSha256,
            'metadata' => $metadata ?: null,
            'created_by' => $userId,
            'created_at' => now(),
        ]);
    }

    private function audit(
        int $userId,
        string $action,
        TreasuryBankDepositInvestigation $investigation,
        array $values
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => TreasuryBankDepositInvestigation::class,
            'auditable_id' => $investigation->id,
            'reference' => 'BANK-DEPOSIT-INVESTIGATION-' . $investigation->id,
            'old_values' => null,
            'new_values' => json_encode($values, JSON_THROW_ON_ERROR),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
