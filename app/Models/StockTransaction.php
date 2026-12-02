<?php

namespace App\Models;

use App\Enums\StockReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StockTransaction extends Model
{
    protected $fillable = [
        'product_id',
        'product_option_combination_id',
        'quantity_before',
        'quantity_delta',
        'quantity_after',
        'reason',
        'source_type',
        'source_id',
        'order_item_id',
        'user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'reason' => StockReason::class,
            'quantity_before' => 'integer',
            'quantity_delta' => 'integer',
            'quantity_after' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function combination(): BelongsTo
    {
        return $this->belongsTo(ProductOptionCombination::class, 'product_option_combination_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
