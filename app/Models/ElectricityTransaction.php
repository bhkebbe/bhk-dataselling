<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectricityTransaction extends Model
{
    use HasFactory;

    protected $fillable = [

        'user_id',

        'reference',

        'disco',

        'meter_number',

        'meter_type',

        'amount',

        'customer_name',

        'customer_address',

        'commission',

        'platform_profit',

        'provider',

        'provider_reference',

        'token',

        'status',

        'provider_response',

    ];


    protected $casts = [

        'amount' => 'decimal:2',

        'commission' => 'decimal:2',

        'platform_profit' => 'decimal:2',

    ];


    /**
     * Transaction owner.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
