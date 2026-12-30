<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AirtimeProviderStatusCheck extends Model
{
    protected $table = 'airtime_provider_status_checks';

    public $timestamps = false;

    protected $fillable = [
        'airtime_transaction_id',
        'transaction_reference',
        'provider',
        'provider_reference',
        'verification_source',
        'adapter_classification',
        'reference_verified',
        'http_status',
        'http_successful',
        'provider_response',
        'check_error',
        'checked_at',
    ];

    protected $casts = [
        'reference_verified' => 'boolean',
        'http_successful' => 'boolean',
        'http_status' => 'integer',
        'checked_at' => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(
            AirtimeTransaction::class,
            'airtime_transaction_id'
        );
    }
}
