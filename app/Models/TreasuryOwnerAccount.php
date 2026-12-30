<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreasuryOwnerAccount extends Model
{
    protected $guarded = [];

    public function transactions(): HasMany
    {
        return $this->hasMany(
            TreasuryOwnerTransaction::class,
            'owner_account_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
