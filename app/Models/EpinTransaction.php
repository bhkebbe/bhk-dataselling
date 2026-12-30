<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class EpinTransaction extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'epin_product_id',
        'reference',
        'exam_type',
        'product',
        'amount',
        'quantity',
        'commission',
        'platform_profit',
        'provider',
        'provider_reference',
        'status',
        'pin',
        'provider_response',
    ];
    protected $casts = [
        'amount' => 'decimal:2',
        'commission' => 'decimal:2',
        'platform_profit' => 'decimal:2',
        'quantity' => 'integer',
    ];
    /**
     * Transaction owner.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class
        );
    }
    /**
     * EPIN product purchased.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(
            EpinProduct::class,
            'epin_product_id'
        );
    }
}
