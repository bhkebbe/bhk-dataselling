<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreasuryBankAccount extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'account_number_encrypted' => 'encrypted',
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TreasuryBankTransaction::class, 'bank_account_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(TreasuryBankDeposit::class, 'bank_account_id');
    }
}
