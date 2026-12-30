<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataVoucherPrintJob extends Model
{
    protected $fillable = [
        'reference', 'template_id', 'print_type', 'reason',
        'status', 'copies', 'generated_by', 'generated_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'copies' => 'integer',
            'generated_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DataVoucherPrintTemplate::class, 'template_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DataVoucherPrintJobItem::class, 'print_job_id');
    }
}
