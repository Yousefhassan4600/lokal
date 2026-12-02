<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductOptionCombination extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'image',
        'price',
        'cost_price',
        'discount_type',
        'discount_value',
        'price_after_discount',
        'sku',
        'max_num_in_order',
        'quantity',
        'min_quantity',
        'is_active',
        'is_available',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_available' => 'boolean',
        ];
    }

    public function scopeStorefrontVisible(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('is_active'), true)
            ->whereNull($this->qualifyColumn('deleted_at'));
    }

    public function isStorefrontVisible(): bool
    {
        return $this->is_active && $this->deleted_at === null;
    }

    public function isStorefrontUnavailable(): bool
    {
        return ! $this->is_available;
    }

    public function hasNoStorefrontStock(): bool
    {
        return $this->quantity !== null && $this->quantity <= 0;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function productWithTrashed(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function combinations()
    {
        return $this->hasMany(ProductOptionCombinationId::class, 'product_combination_id');
    }

    public function getProductNameWithOptionsNamesAttribute(): string
    {
        $productName = $this->product?->name;

        if (! $productName) {
            return __('Product');
        }

        $options = $this->combinations->map(function ($combination) {
            return $combination->productOption?->option?->name;
        })->filter()->implode('-');

        return $options ? $productName.' ( '.$options.' ) ' : $productName;
    }

    public function getHistoricalProductNameWithOptionsNamesAttribute(): string
    {
        $productName = $this->productWithTrashed?->name;

        if (! $productName) {
            return __('Product');
        }

        $options = $this->combinations->map(function ($combination) {
            return $combination->productOption?->option?->name;
        })->filter()->implode('-');

        return $options ? $productName.' ( '.$options.' ) ' : $productName;
    }
}
