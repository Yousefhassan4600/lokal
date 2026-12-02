<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItemAddition extends Model
{
    protected $fillable = [
        'cart_item_id',
        'product_addition_id',
        'price',
    ];

    protected $casts = [
        'price' => 'float',
    ];

    public function cartItem(): BelongsTo
    {
        return $this->belongsTo(CartItem::class);
    }

    public function productAddition(): BelongsTo
    {
        return $this->belongsTo(ProductAddition::class);
    }

    protected static function booted(): void
    {
        parent::booted();

        static::creating(static function ($model) {
            $model->price = $model->productAddition->price;
        });
    }
}
