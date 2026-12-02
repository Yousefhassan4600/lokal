<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use App\Support\SkuLabelImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class Product extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [

        'sort',
        'name',
        'description',
        'slug',
        'image',
        'images',
        'brand_id',
        'price',
        'cost_price',
        'discount_type',
        'discount_value',
        'price_after_discount',
        'max_num_in_order',
        'quantity_level',
        'quantity',
        'min_quantity',
        'sku',
        'sku_image',
        'is_active',
        'is_available',
        'is_best',
        'is_home_screen',
        'rating',
        'deleted_by',
        'model_path',
        'showroom_slot',
    ];

    protected $casts = [

        'images' => 'array',
        'is_active' => 'boolean',
        'is_available' => 'boolean',
        'is_best' => 'boolean',
        'is_home_screen' => 'boolean',
    ];

    public array $translatable = ['name', 'description'];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'product_categories')->withTimestamps();
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'product_tags')->withTimestamps();
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'product_groups')->withTimestamps();
    }

    public function productOptions()
    {
        return $this->hasMany(ProductOption::class, 'product_id', 'id');
    }

    public function productOptionCombinations()
    {
        return $this->hasMany(ProductOptionCombination::class, 'product_id', 'id');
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

    public function isStorefrontUnavailable(?ProductOptionCombination $combination = null): bool
    {
        if ($this->quantity_level !== 'options') {
            return ! $this->is_available;
        }

        if ($combination) {
            return $combination->isStorefrontUnavailable();
        }

        $combinations = $this->relationLoaded('productOptionCombinations')
            ? $this->productOptionCombinations
            : $this->productOptionCombinations()->get();

        return $combinations->doesntContain(fn (ProductOptionCombination $item): bool => $item->isStorefrontVisible()
            && ! $item->isStorefrontUnavailable());
    }

    public function hasNoStorefrontStock(?ProductOptionCombination $combination = null): bool
    {
        if ($this->quantity_level === 'options') {
            return $combination?->hasNoStorefrontStock() === true;
        }

        return $this->quantity !== null && $this->quantity <= 0;
    }

    public function canBePurchased(?ProductOptionCombination $combination = null): bool
    {
        if (! $this->isStorefrontVisible() || $this->isStorefrontUnavailable($combination)) {
            return false;
        }

        if ($this->quantity_level === 'options' && (! $combination || ! $combination->isStorefrontVisible())) {
            return false;
        }

        return ! $this->hasNoStorefrontStock($combination);
    }

    public function isOutOfStock(?ProductOptionCombination $combination = null): bool
    {
        if (! $this->isStorefrontVisible() || $this->isStorefrontUnavailable($combination)) {
            return true;
        }

        if ($this->quantity_level === 'options' && $combination) {
            return ! $combination->isStorefrontVisible()
                || $this->hasNoStorefrontStock($combination);
        }

        if ($this->quantity_level !== 'options') {
            return $this->hasNoStorefrontStock();
        }

        $combinations = $this->relationLoaded('productOptionCombinations')
            ? $this->productOptionCombinations
            : $this->productOptionCombinations()->get();

        return $combinations->doesntContain(fn (ProductOptionCombination $item): bool => $item->isStorefrontVisible()
            && ! $item->isStorefrontUnavailable()
            && ! $item->hasNoStorefrontStock());
    }

    public function availableQuantity(?ProductOptionCombination $combination = null): ?int
    {
        if ($this->isOutOfStock($combination)) {
            return 0;
        }

        if ($this->quantity_level === 'options') {
            return $combination?->quantity === null ? null : (int) $combination->quantity;
        }

        return $this->quantity === null ? null : (int) $this->quantity;
    }

    public function productAdditions()
    {
        return $this->hasMany(ProductAddition::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function skuImageUrl(): ?string
    {
        return filled($this->sku_image)
            ? Storage::disk('public')->url($this->sku_image)
            : null;
    }

    public function getAvgRateAttribute(mixed $value): float
    {
        return round((float) ($value ?? 5), 1);
    }

    public function productImages()
    {
        return $this->hasMany(ProductImage::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (blank($product->sku)) {
                $product->sku_image = null;

                return;
            }
            if ($product->isDirty(['sku', 'name', 'price', 'price_after_discount']) || ! $product->sku_image) {
                $path = 'sku-images/'.hash('sha256', $product->sku).'.png';
                Storage::disk('public')->put($path, SkuLabelImage::generate($product->sku, $product->getTranslation('name', 'ar', false), $product->getTranslation('name', 'en', false), (float) ($product->price_after_discount ?? $product->price), store_currency_label()));
                $product->sku_image = $path;
            }
        });
    }
}
