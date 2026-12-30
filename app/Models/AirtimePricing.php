<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AirtimePricing extends Model
{
    protected $fillable = [
        'network',
        'network_code',
        'discount_rate',
        'status',
    ];

    protected $casts = [
        'discount_rate' => 'decimal:2',
        'status' => 'boolean',
    ];
}