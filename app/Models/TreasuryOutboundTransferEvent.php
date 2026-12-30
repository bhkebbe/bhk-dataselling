<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class TreasuryOutboundTransferEvent extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Treasury transfer events are immutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('Treasury transfer events cannot be deleted.');
        });
    }

    public function outboundTransfer(): BelongsTo
    {
        return $this->belongsTo(TreasuryOutboundTransfer::class, 'outbound_transfer_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
