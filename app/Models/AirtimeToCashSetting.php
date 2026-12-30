<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AirtimeToCashSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'network',
        'is_enabled',
        'customer_rate',
        'minimum_amount',
        'maximum_amount',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'customer_rate' => 'decimal:4',
        'minimum_amount' => 'decimal:2',
        'maximum_amount' => 'decimal:2',
    ];
}