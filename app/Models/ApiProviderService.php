<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiProviderService extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_id',
        'service_code',
        'network_code',
        'is_enabled',
        'priority',
        'is_primary',
        'primary_scope',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'priority' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ApiProvider::class, 'provider_id');
    }

    public function isAvailable(): bool
    {
        return $this->is_enabled
            && $this->provider !== null
            && $this->provider->is_enabled
            && $this->provider->isConfigured()
            && $this->provider->health_status !== 'unavailable';
    }
}
