<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'api_base_url',
        'auth_type',
        'credentials',
        'configuration',
        'is_enabled',
        'health_status',
        'last_health_check_at',
        'consecutive_failures',
        'average_response_ms',
        'last_error',
        'wallet_balance',
        'balance_currency',
        'balance_status',
        'last_balance_check_at',
        'balance_error',
    ];

    protected $hidden = [
        'credentials',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'configuration' => 'array',
            'is_enabled' => 'boolean',
            'last_health_check_at' => 'datetime',
            'consecutive_failures' => 'integer',
            'average_response_ms' => 'integer',
            'wallet_balance' => 'decimal:2',
            'last_balance_check_at' => 'datetime',
        ];
    }

    public function services(): HasMany
    {
        return $this->hasMany(ApiProviderService::class, 'provider_id');
    }

    public function enabledServices(): HasMany
    {
        return $this->services()->where('is_enabled', true);
    }

    public function epinSupplierMappings(): HasMany
    {
        return $this->hasMany(EpinSupplierProductMapping::class, 'provider_id');
    }

    public function epinSupplierPurchases(): HasMany
    {
        return $this->hasMany(EpinSupplierPurchase::class, 'provider_id');
    }

    public function isConfigured(): bool
    {
        if (!filled($this->api_base_url)) {
            return false;
        }

        if ($this->auth_type === 'none') {
            return true;
        }

        return is_array($this->credentials)
            && !empty($this->credentials);
    }
}
