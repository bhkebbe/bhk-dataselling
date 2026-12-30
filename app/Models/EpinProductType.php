<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EpinProductType extends Model
{
    protected $table = 'epin_product_types';

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'sort_order',
        'archived_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(EpinProduct::class, 'epin_product_type_id');
    }
}
