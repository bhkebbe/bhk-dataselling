<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucherPrintTemplate extends Model
{
    protected $fillable = [
        'name', 'paper_size', 'template_content', 'layout_settings',
        'is_default', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'layout_settings' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(DataVoucherPrintJob::class, 'template_id');
    }
}
