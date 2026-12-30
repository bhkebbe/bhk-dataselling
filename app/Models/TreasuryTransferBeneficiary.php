<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreasuryTransferBeneficiary extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'account_number_encrypted' => 'encrypted',
            'wallet_identifier_encrypted' => 'encrypted',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function outboundTransfers(): HasMany
    {
        return $this->hasMany(TreasuryOutboundTransfer::class, 'beneficiary_id');
    }
}
