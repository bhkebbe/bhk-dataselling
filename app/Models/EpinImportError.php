<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EpinImportError extends Model
{
    use HasFactory;

    protected $table = 'epin_import_errors';

    protected $fillable = [
        'batch_id',
        'row_number',
        'error_code',
        'message',
    ];

    protected $casts = [
        'batch_id' => 'integer',
        'row_number' => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(EpinInventoryBatch::class, 'batch_id');
    }
}
