<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataVoucherImportError extends Model
{
    protected $fillable = [
        'batch_id', 'row_number', 'error_code',
        'safe_message', 'row_metadata',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'row_metadata' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DataVoucherStockBatch::class, 'batch_id');
    }
}
