<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataVoucherPrintJobItem extends Model
{
    protected $fillable = ['print_job_id', 'voucher_id', 'copies'];

    protected function casts(): array
    {
        return ['copies' => 'integer'];
    }

    public function printJob(): BelongsTo
    {
        return $this->belongsTo(DataVoucherPrintJob::class, 'print_job_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(DataVoucher::class, 'voucher_id');
    }
}
