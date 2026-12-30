<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppConversation extends Model
{
    protected $table = 'whatsapp_conversations';

    protected $fillable = [
        'wa_id',
        'phone_number',
        'state',
        'current_voucher_id',
        'recipient_phone',
        'context',
        'expires_at',
        'last_activity_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'expires_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function currentVoucher(): BelongsTo
    {
        return $this->belongsTo(DataVoucher::class, 'current_voucher_id');
    }
}
