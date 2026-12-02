<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemAddition extends Model
{
    protected $fillable = [
        'order_item_id',
        'product_addition_id',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function productAddition(): BelongsTo
    {
        return $this->belongsTo(ProductAddition::class);
    }
}
