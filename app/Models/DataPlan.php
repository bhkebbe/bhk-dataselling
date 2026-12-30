<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider',
        'variation_id',
        'network',
        'network_code',
        'plan_name',
        'validity',
        'provider_price',
        'selling_price',
        'commission_rate',
        'commission_amount',
        'status',
        'availability',
    ];

    protected $casts = [
        'provider_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    public function isAvailable(): bool
    {
        return $this->status === 'active'
            && $this->availability === 'Available';
    }
}