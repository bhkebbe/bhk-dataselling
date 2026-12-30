<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class TreasuryBankDepositInvestigationEntry extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'investigation_id',
        'action',
        'note',
        'evidence_path',
        'evidence_sha256',
        'metadata',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException(
                'Investigation entries are immutable and cannot be updated.'
            );
        });

        static::deleting(function (): never {
            throw new LogicException(
                'Investigation entries are immutable and cannot be deleted.'
            );
        });
    }

    public function investigation(): BelongsTo
    {
        return $this->belongsTo(
            TreasuryBankDepositInvestigation::class,
            'investigation_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
