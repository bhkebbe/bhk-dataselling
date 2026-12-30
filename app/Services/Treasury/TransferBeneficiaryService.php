<?php

namespace App\Services\Treasury;

use App\Models\TreasuryTransferBeneficiary;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TransferBeneficiaryService
{
    public function create(array $data, int $actorId): TreasuryTransferBeneficiary
    {
        return DB::transaction(function () use ($data, $actorId) {
            $type = $data['recipient_type'];

            if (!in_array($type, ['bank', 'wallet'], true)) {
                throw ValidationException::withMessages([
                    'recipient_type' => 'Select a valid recipient type.',
                ]);
            }

            $last4 = $type === 'bank'
                ? substr($data['account_number'], -4)
                : substr($data['wallet_identifier'], -4);

            $beneficiary = TreasuryTransferBeneficiary::create([
                'recipient_type' => $type,
                'beneficiary_name' => $data['beneficiary_name'],
                'institution_name' => $type === 'bank'
                    ? $data['institution_name']
                    : null,
                'account_number_encrypted' => $type === 'bank'
                    ? $data['account_number']
                    : null,
                'account_number_last4' => $type === 'bank' ? $last4 : null,
                'bank_code' => $type === 'bank'
                    ? ($data['bank_code'] ?? null)
                    : null,
                'wallet_provider' => $type === 'wallet'
                    ? $data['wallet_provider']
                    : null,
                'wallet_identifier_encrypted' => $type === 'wallet'
                    ? $data['wallet_identifier']
                    : null,
                'wallet_identifier_last4' => $type === 'wallet' ? $last4 : null,
                'currency' => 'NGN',
                'verification_status' => 'pending',
                'is_active' => true,
                'created_by' => $actorId,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->audit(
                'treasury.transfer_beneficiary.created',
                $beneficiary,
                null,
                $this->safeValues($beneficiary),
                $actorId
            );

            return $beneficiary;
        });
    }

    public function verify(int $beneficiaryId, int $actorId): TreasuryTransferBeneficiary
    {
        return DB::transaction(function () use ($beneficiaryId, $actorId) {
            $beneficiary = TreasuryTransferBeneficiary::query()
                ->lockForUpdate()
                ->findOrFail($beneficiaryId);

            if (!$beneficiary->is_active) {
                throw new RuntimeException(
                    'Activate this beneficiary before verifying it.'
                );
            }

            if ($beneficiary->verification_status === 'verified') {
                throw new RuntimeException('This beneficiary is already verified.');
            }

            $oldValues = [
                'verification_status' => $beneficiary->verification_status,
                'verified_by' => $beneficiary->verified_by,
                'verified_at' => $beneficiary->verified_at?->toDateTimeString(),
            ];

            $beneficiary->verification_status = 'verified';
            $beneficiary->verified_by = $actorId;
            $beneficiary->verified_at = now();
            $beneficiary->save();

            $this->audit(
                'treasury.transfer_beneficiary.verified',
                $beneficiary,
                $oldValues,
                [
                    'verification_status' => 'verified',
                    'verified_by' => $actorId,
                    'verified_at' => $beneficiary->verified_at?->toDateTimeString(),
                ],
                $actorId
            );

            return $beneficiary;
        });
    }

    public function toggleActive(
        int $beneficiaryId,
        int $actorId
    ): TreasuryTransferBeneficiary {
        return DB::transaction(function () use ($beneficiaryId, $actorId) {
            $beneficiary = TreasuryTransferBeneficiary::query()
                ->lockForUpdate()
                ->findOrFail($beneficiaryId);

            $oldStatus = (bool) $beneficiary->is_active;
            $beneficiary->is_active = !$oldStatus;
            $beneficiary->save();

            $this->audit(
                'treasury.transfer_beneficiary.status_changed',
                $beneficiary,
                ['is_active' => $oldStatus],
                ['is_active' => (bool) $beneficiary->is_active],
                $actorId
            );

            return $beneficiary;
        });
    }

    private function safeValues(TreasuryTransferBeneficiary $beneficiary): array
    {
        return [
            'recipient_type' => $beneficiary->recipient_type,
            'beneficiary_name' => $beneficiary->beneficiary_name,
            'institution_name' => $beneficiary->institution_name,
            'account_number_last4' => $beneficiary->account_number_last4,
            'bank_code' => $beneficiary->bank_code,
            'wallet_provider' => $beneficiary->wallet_provider,
            'wallet_identifier_last4' => $beneficiary->wallet_identifier_last4,
            'currency' => $beneficiary->currency,
            'verification_status' => $beneficiary->verification_status,
            'is_active' => (bool) $beneficiary->is_active,
        ];
    }

    private function audit(
        string $action,
        TreasuryTransferBeneficiary $beneficiary,
        ?array $oldValues,
        ?array $newValues,
        int $actorId
    ): void {
        DB::table('treasury_audit_logs')->insert([
            'user_id' => $actorId,
            'action' => $action,
            'auditable_type' => TreasuryTransferBeneficiary::class,
            'auditable_id' => $beneficiary->id,
            'reference' => 'BENEFICIARY-' . $beneficiary->id,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
