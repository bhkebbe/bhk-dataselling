<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessFinancialEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_type',
        'source_id',
        'source_reference',
        'user_id',
        'actor_role',
        'service_code',
        'provider_code',
        'provider_reference',
        'sales_amount',
        'provider_cost',
        'agent_commission',
        'gross_profit',
        'net_profit',
        'cost_source',
        'currency',
        'status',
        'occurred_at',
        'reversed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'user_id' => 'integer',

            'sales_amount' => 'decimal:2',
            'provider_cost' => 'decimal:2',
            'agent_commission' => 'decimal:2',
            'gross_profit' => 'decimal:2',
            'net_profit' => 'decimal:2',

            'occurred_at' => 'datetime',
            'reversed_at' => 'datetime',

            'metadata' => 'array',
        ];
    }

    /**
     * User who made the purchase.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to confirmed successful financial entries.
     */
    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', 'successful');
    }

    /**
     * Scope entries belonging to a particular service.
     */
    public function scopeForService(
        Builder $query,
        string $serviceCode
    ): Builder {
        return $query->where('service_code', $serviceCode);
    }

    /**
     * Scope entries within a date range.
     */
    public function scopeBetweenDates(
        Builder $query,
        $startDate,
        $endDate
    ): Builder {
        return $query->whereBetween('occurred_at', [
            $startDate,
            $endDate,
        ]);
    }

    /**
     * Determine whether the provider cost is known.
     */
    public function hasKnownProviderCost(): bool
    {
        return $this->provider_cost !== null;
    }

    /**
     * Determine whether profit can be reliably calculated.
     */
    public function hasCalculatedProfit(): bool
    {
        return $this->provider_cost !== null
            && $this->gross_profit !== null;
    }

    /**
     * Calculate gross profit from recorded sales and provider cost.
     * Returns null when provider cost is unknown.
     */
    public function calculateGrossProfit(): ?float
    {
        if ($this->provider_cost === null) {
            return null;
        }

        return round(
            (float) $this->sales_amount
            - (float) $this->provider_cost,
            2
        );
    }

    /**
     * Calculate net contribution after agent commission.
     * Returns null when provider cost is unknown.
     */
    public function calculateNetProfit(): ?float
    {
        $grossProfit = $this->calculateGrossProfit();

        if ($grossProfit === null) {
            return null;
        }

        return round(
            $grossProfit - (float) $this->agent_commission,
            2
        );
    }
}
