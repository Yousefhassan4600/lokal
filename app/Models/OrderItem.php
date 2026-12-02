<?php

namespace App\Models;

use App\Enums\OrderItemRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderItem extends Model
{
    use SoftDeletes;

    protected $fillable = [

        'order_id',
        'parent_order_item_id',
        'line_role',
        'product_id',
        'product_option_combination_id',
        'price',
        'coupon_discount',
        'tamayouz_discount',
        'total_discount',
        'final_price',
        'cost_price',
        'quantity',
        'sub_total',
        'total',
        'notes',
        'is_returned',
        'return_quantity',
        'is_available',
    ];

    protected $casts = [
        'is_returned' => 'boolean',
        'is_available' => 'boolean',
        'line_role' => OrderItemRole::class,
        'price' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'tamayouz_discount' => 'decimal:2',
        'total_discount' => 'decimal:2',
        'final_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'sub_total' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function productOptionCombination(): BelongsTo
    {
        return $this->belongsTo(ProductOptionCombination::class, 'product_option_combination_id', 'id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function orderItemAdditions(): HasMany
    {
        return $this->hasMany(OrderItemAddition::class);
    }

    /**
     * Get total including additions.
     * OrderItem.total = product price * quantity (no additions)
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
     * Get the total cost of all additions for this order item.
     */
    public function getAdditionsTotalAttribute(): float
    {
        return $this->orderItemAdditions->sum('price') * $this->quantity;
    }

    protected static function booted(): void
    {
        parent::booted();

        // Only set prices on CREATE - once order is placed, prices are LOCKED
        // Customer already paid this price, never change it
        static::creating(static function ($model) {
            if ($model->productOptionCombination && $model->final_price === null) {
                $combination = $model->productOptionCombination;
                $product = $combination->product;

                // Store product_id directly so we don't lose it if combination is deleted
                $model->product_id = $product?->id;
                $model->price = $combination->price;

                $model->final_price = $combination->price_after_discount ?? $combination->price;
            }

            if ($model->cost_price === null) {
                $model->cost_price = $model->productOptionCombination?->cost_price
                    ?? $model->productOptionCombination?->product?->cost_price
                    ?? $model->product?->cost_price
                    ?? 0;
            }

            $model->sub_total ??= ($model->final_price * $model->quantity);
            $model->total ??= $model->sub_total - ($model->total_discount ?? 0);
        });

        // On UPDATE: only recalculate totals if quantity changed, but KEEP the original prices
        // Never change final_price because the customer already paid it.
        static::updating(static function ($model) {
            // Only recalculate sub_total and total based on EXISTING final_price
            // This preserves the price the customer paid at checkout
            $model->sub_total = ($model->final_price * $model->quantity);
            $model->total = $model->sub_total - ($model->total_discount ?? 0);
        });
    }
}
