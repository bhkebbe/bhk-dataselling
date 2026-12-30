<?php

namespace App\Services\Data;

use App\Models\DataPurchaseOutbox;
use App\Models\DataTransaction;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DataPurchaseOutboxService
{
    /**
     * Create an immutable AccessVTU purchase instruction.
     *
     * Call this inside the same DB transaction as the customer
     * wallet debit and treasury purchase entry.
     */
    public function createForAccessVtu(
        DataTransaction $transaction,
        array $plan,
        string $phoneNumber
    ): DataPurchaseOutbox {
        if (strtolower(trim((string) $transaction->provider)) !== 'accessvtu') {
            throw new RuntimeException(
                'The outbox currently supports AccessVTU data purchases only.'
            );
        }

        if (strtolower(trim((string) ($plan['provider'] ?? ''))) !== 'accessvtu') {
            throw new RuntimeException(
                'Cannot create outbox instruction: plan provider must be AccessVTU.'
            );
        }

        $variationId = filter_var(
            $plan['variation_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($variationId === false || $variationId === null || $variationId <= 0) {
            throw new RuntimeException(
                'Cannot create outbox instruction: invalid AccessVTU plan identifier.'
            );
        }

        if (
            !preg_match('/^0[7-9][0-1][0-9]{8}$/', $phoneNumber)
            || $phoneNumber !== (string) $transaction->phone_number
        ) {
            throw new RuntimeException(
                'Cannot create outbox instruction: phone number does not match the transaction.'
            );
        }

        if (trim((string) $transaction->reference) === '') {
            throw new RuntimeException(
                'Cannot create outbox instruction: transaction reference is missing.'
            );
        }

        $network = (string) ($plan['network'] ?? $transaction->network);
        $planName = (string) ($plan['plan_name'] ?? $transaction->plan);
        $networkCode = isset($plan['network_code'])
            ? (string) $plan['network_code']
            : null;

        if (
            $network !== (string) $transaction->network
            || $planName !== (string) $transaction->plan
        ) {
            throw new RuntimeException(
                'Cannot create outbox instruction: plan snapshot does not match the transaction.'
            );
        }

        if ($transaction->provider_cost === null) {
            throw new RuntimeException(
                'Cannot create outbox instruction: saved provider cost is missing.'
            );
        }

        $providerCost = $this->normaliseProviderCost(
            (string) $transaction->provider_cost
        );

        $payload = [
            'phone' => $phoneNumber,
            'plan' => (string) $variationId,
            'bypass' => false,
            'request-id' => (string) $transaction->reference,
        ];

        return DB::transaction(function () use (
            $transaction,
            $variationId,
            $network,
            $planName,
            $networkCode,
            $phoneNumber,
            $providerCost,
            $payload
        ) {
            $existing = DataPurchaseOutbox::query()
                ->where('data_transaction_id', $transaction->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existingCost = $existing->provider_cost !== null
                    ? $this->normaliseProviderCost((string) $existing->provider_cost)
                    : null;

                $sameInstruction =
                    $existing->reference === (string) $transaction->reference
                    && $existing->provider === 'accessvtu'
                    && $existing->phone_number === $phoneNumber
                    && $existing->network === $network
                    && $existing->plan_name === $planName
                    && $existing->variation_id === (string) $variationId
                    && $existing->network_code === $networkCode
                    && $existingCost === $providerCost
                    && $existing->request_payload === $payload;

                if (!$sameInstruction) {
                    throw new RuntimeException(
                        'An outbox instruction already exists with different purchase details.'
                    );
                }

                return $existing;
            }

            return DataPurchaseOutbox::create([
                'data_transaction_id' => $transaction->id,
                'reference' => $transaction->reference,
                'provider' => 'accessvtu',
                'phone_number' => $phoneNumber,
                'network' => $network,
                'plan_name' => $planName,
                'variation_id' => (string) $variationId,
                'network_code' => $networkCode,
                'provider_cost' => $transaction->provider_cost,
                'request_payload' => $payload,
                'status' => DataPurchaseOutbox::STATUS_READY,
                'attempt_count' => 0,
            ]);
        });
    }

    /**
     * Normalise provider cost using exact decimal arithmetic.
     */
    private function normaliseProviderCost(string $amount): string
    {
        $amount = trim($amount);

        if (!preg_match('/^\d{1,18}(?:\.\d{1,2})?$/', $amount)) {
            throw new RuntimeException(
                'Provider cost must be a valid positive amount with at most two decimal places.'
            );
        }

        $decimal = BigDecimal::of($amount)
            ->toScale(2, RoundingMode::UNNECESSARY);

        if ($decimal->compareTo(BigDecimal::zero()) <= 0) {
            throw new RuntimeException(
                'Provider cost must be greater than zero.'
            );
        }

        return (string) $decimal;
    }
}
