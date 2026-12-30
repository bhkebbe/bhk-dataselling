<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AirtimeToCashProviderNetwork extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'network',
        'is_enabled',
        'provider_rate',
        'provider_fee',
        'minimum_amount',
        'maximum_amount',
        'configuration',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'provider_rate' => 'decimal:4',
        'provider_fee' => 'decimal:2',
        'minimum_amount' => 'decimal:2',
        'maximum_amount' => 'decimal:2',
        'configuration' => 'array',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AirtimeToCashProvider::class, 'provider_id');
    }
}