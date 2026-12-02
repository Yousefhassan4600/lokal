<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CartItem extends Model
{
    use SoftDeletes;

    protected $fillable = [

        'cart_id',
        'product_id',
        'product_option_combination_id',
        'quantity',
        'total',
        'price',
        'price_after_discount',
        'notes',
        'additions',
        'deleted_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'price_after_discount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'cart_id', 'id');
    }

    /**
     * Get product through the productOptionCombination
     */
    public function product(): ?Product
    {
        return $this->productOptionCombination?->product;
    }

    public function productOptionCombination(): BelongsTo
    {
        return $this->belongsTo(ProductOptionCombination::class, 'product_option_combination_id', 'id');
    }

    public function cartItemAdditions(): HasMany
    {
        return $this->hasMany(CartItemAddition::class);
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Get total including additions.
     * CartItem.total = product price * quantity (no additions)
     * This method adds the additions cost.
     */
    public function getTotalWithAdditionsAttribute(): float
    {
        return $this->total + $this->additions_total;
    }

    public function getTotalWithAdditions(): float
    {
        return $this->total + $this->additions_total;
    }

    /**
     * Get the total cost of all additions for this cart item.
     */
    public function getAdditionsTotalAttribute(): float
    {
        return $this->cartItemAdditions->sum('price') * $this->quantity;
    }

    protected static function booted(): void
    {
        parent::booted();

        static::creating(static function ($model) {
            if ($model->product_option_combination_id) {
                $combination = ProductOptionCombination::query()
                    ->find($model->product_option_combination_id);
                if ($combination) {
                    $model->product_id = $combination->product_id;
                    $model->price = $combination->price;
                    $model->price_after_discount = $combination->price_after_discount ?? $combination->price;
                }
            }
            $model->total = ($model->price_after_discount * $model->quantity);
        });

        static::updating(static function ($model) {
            if ($model->product_option_combination_id) {
                $combination = ProductOptionCombination::query()
                    ->find($model->product_option_combination_id);
                if ($combination) {
                    $model->price = $combination->price;
                    $model->price_after_discount = $combination->price_after_discount ?? $combination->price;
                }
            }
            $model->total = ($model->price_after_discount * $model->quantity);
        });
    }
}
