<?php

namespace App\Services\Finance;

use App\Models\BusinessFinancialEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BusinessFinancialService
{
    /**
     * Record a successfully delivered service transaction.
     *
     * Provider cost may remain null when it cannot be verified.
     * Duplicate source transactions are never recorded twice.
     */
    public function recordSuccessful(
        Model $source,
        array $financials
    ): BusinessFinancialEntry {
        if ($source->getAttribute('status') !== 'successful') {
            throw new InvalidArgumentException(
                'Only successful transactions can be recorded as sales.'
            );
        }

        foreach ([
            'service_code',
            'sales_amount',
        ] as $required) {
            if (!array_key_exists($required, $financials)) {
                throw new InvalidArgumentException(
                    "Missing financial field: {$required}"
                );
            }
        }

        $salesAmount = round(
            (float) $financials['sales_amount'],
            2
        );

        $providerCost = array_key_exists('provider_cost', $financials)
            && $financials['provider_cost'] !== null
                ? round((float) $financials['provider_cost'], 2)
                : null;

        $agentCommission = round(
            (float) ($financials['agent_commission'] ?? 0),
            2
        );

        if ($salesAmount < 0 || $agentCommission < 0) {
            throw new InvalidArgumentException(
                'Sales and commission amounts cannot be negative.'
            );
        }

        if ($providerCost !== null && $providerCost < 0) {
            throw new InvalidArgumentException(
                'Provider cost cannot be negative.'
            );
        }

        $grossProfit = $providerCost !== null
            ? round($salesAmount - $providerCost, 2)
            : null;

        $netProfit = $grossProfit !== null
            ? round($grossProfit - $agentCommission, 2)
            : null;

        $user = $source->relationLoaded('user')
            ? $source->getRelation('user')
            : $source->user()->first();

        $sourceReference = $source->getAttribute('reference');

        if (!filled($sourceReference)) {
            throw new InvalidArgumentException(
                'The source transaction has no reference.'
            );
        }

        return DB::transaction(function () use (
            $source,
            $financials,
            $salesAmount,
            $providerCost,
            $agentCommission,
            $grossProfit,
            $netProfit,
            $user,
            $sourceReference
        ) {
            $identity = [
                'source_type' => $source->getMorphClass(),
                'source_id' => $source->getKey(),
            ];

            $entry = BusinessFinancialEntry::firstOrCreate(
                $identity,
                [
                    'source_reference' => $sourceReference,
                    'user_id' => $source->getAttribute('user_id'),
                    'actor_role' => $user?->role,
                    'service_code' => $financials['service_code'],
                    'provider_code' => $financials['provider_code']
                        ?? $source->getAttribute('provider'),
                    'provider_reference' => $financials['provider_reference']
                        ?? $source->getAttribute('provider_reference'),
                    'sales_amount' => $salesAmount,
                    'provider_cost' => $providerCost,
                    'agent_commission' => $agentCommission,
                    'gross_profit' => $grossProfit,
                    'net_profit' => $netProfit,
                    'cost_source' => $financials['cost_source'] ?? null,
                    'currency' => $financials['currency'] ?? 'NGN',
                    'status' => 'successful',
                    'occurred_at' => $financials['occurred_at']
                        ?? $source->getAttribute('resolved_at')
                        ?? $source->getAttribute('created_at')
                        ?? now(),
                    'metadata' => $financials['metadata'] ?? null,
                ]
            );

            $entry = BusinessFinancialEntry::query()
                ->whereKey($entry->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Reconcile only an unknown cost. Never replace an existing
            // verified cost with a later value from another response.
            if ($entry->provider_cost === null && $providerCost !== null) {
                $metadata = $entry->metadata ?? [];
                $metadata['provider_cost_reconciliation'] = [
                    'cost_source' => $financials['cost_source'] ?? null,
                    'reconciled_at' => now()->toISOString(),
                ];

                $reconciledGrossProfit = round(
                    (float) $entry->sales_amount - $providerCost,
                    2
                );

                $entry->forceFill([
                    'provider_cost' => $providerCost,
                    'gross_profit' => $reconciledGrossProfit,
                    'net_profit' => round(
                        $reconciledGrossProfit - (float) $entry->agent_commission,
                        2
                    ),
                    'cost_source' => $financials['cost_source'] ?? null,
                    'metadata' => $metadata,
                ])->save();
            }

            return $entry;
        });
    }

    /**
     * Calculate total confirmed sales for a period.
     */
    public function totalSales($startDate, $endDate): float
    {
        return (float) BusinessFinancialEntry::successful()
            ->betweenDates($startDate, $endDate)
            ->sum('sales_amount');
    }

    /**
     * Calculate provider costs for entries with known costs.
     */
    public function totalProviderCosts($startDate, $endDate): float
    {
        return (float) BusinessFinancialEntry::successful()
            ->betweenDates($startDate, $endDate)
            ->whereNotNull('provider_cost')
            ->sum('provider_cost');
    }

    /**
     * Calculate gross profit only where provider cost is known.
     */
    public function totalGrossProfit($startDate, $endDate): float
    {
        return (float) BusinessFinancialEntry::successful()
            ->betweenDates($startDate, $endDate)
            ->whereNotNull('gross_profit')
            ->sum('gross_profit');
    }

    /**
     * Calculate recorded agent commissions.
     */
    public function totalAgentCommissions($startDate, $endDate): float
    {
        return (float) BusinessFinancialEntry::successful()
            ->betweenDates($startDate, $endDate)
            ->sum('agent_commission');
    }

    /**
     * Calculate net contribution where provider costs are known.
     */
    public function totalNetProfit($startDate, $endDate): float
    {
        return (float) BusinessFinancialEntry::successful()
            ->betweenDates($startDate, $endDate)
            ->whereNotNull('net_profit')
            ->sum('net_profit');
    }
}
