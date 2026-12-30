<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'password',
        'otp_hash',
        'otp_channel',
        'otp_expires_at',
        'otp_attempts',
        'otp_sent_at',
    ];

    protected $casts = [
        'otp_expires_at' => 'datetime',
        'otp_sent_at' => 'datetime',
    ];
}