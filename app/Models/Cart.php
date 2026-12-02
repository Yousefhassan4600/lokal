<?php

namespace App\Models;

use App\Actions\Orders\OrderPricingService;
use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cart extends Model
{
    use SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'customer_id',
        'session_id',
        'sub_total',
        'total',
        'delivery_cost',
        'tax_rate',
        'tax',
        'notes',
        'coupon_id',
        'deleted_by',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Get all items including soft-deleted ones.
     * Used when viewing orders (cart is soft-deleted after order creation).
     */
    public function allItems(): HasMany|Builder
    {
        return $this->hasMany(CartItem::class)->withTrashed();
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    /**
     * Recalculate cart sub_total and total.
     * Call this after adding/updating/removing cart items.
     */
    public function recalculateTotals(): self
    {
        // Refresh items relationship to get latest data
        $this->load($this->calculationRelations());

        if ($this->items->count() === 0) {
            // Delete the entire cart when no items remain
            $this->forceDelete();

            return $this;
        }

        // First pass: reset items to their current product-option price.
        foreach ($this->items as $item) {
            $combination = $item->productOptionCombination;

            // Skip items without combination - they may have been orphaned by product edit
            if (! $combination) {
                continue;
            }

            $effectivePrice = $combination->price_after_discount ?? $combination->price ?? $item->price;

            // Calculate expected total with the effective discounted price
            $expectedTotal = $effectivePrice * $item->quantity;

            $totalNeedsReset = abs($item->total - $expectedTotal) > 0.01;

            if ($totalNeedsReset) {
                // Direct update to avoid triggering hooks that might cause issues
                CartItem::where('id', $item->id)->update([
                    'price_after_discount' => $effectivePrice,
                    'total' => $expectedTotal,
                ]);
            }
        }

        // Reload fresh values after item updates
        $this->load($this->calculationRelations());

        // Second pass: Handle coupon logic (apply_highest_discount) - only if coupon exists
        if ($this->coupon && $this->coupon->apply_highest_discount) {
            $this->applyHighestDiscountToItems();
            // Reload after potential changes
            $this->load([
                'items' => fn ($query) => $query,
                'items.cartItemAdditions' => fn ($query) => $query,
            ]);
        }

        $this->sub_total = $this->items->sum(fn ($item) => $item->getTotalWithAdditions());

        if ($this->coupon && ! $this->coupon->isValidForCart($this)) {
            $this->coupon_id = null;
            $this->unsetRelation('coupon');
        }
        $this->applyStorePricing();

        // Use direct DB update to guarantee persistence
        static::withoutEvents(function () {
            $this->save();
        });

        return $this;
    }

    /**
     * For items where coupon discount is greater than the product discount, revert to original price.
     * This allows the coupon to apply on the original price for maximum savings.
     */
    protected function applyHighestDiscountToItems(): void
    {
        foreach ($this->items as $item) {
            $combination = $item->productOptionCombination;
            if (! $combination) {
                continue;
            }

            $originalPrice = $combination->price ?? 0;

            $currentDiscountedPrice = $combination->price_after_discount ?? $originalPrice;

            $itemHasDiscount = $originalPrice > $currentDiscountedPrice;

            if (! $itemHasDiscount) {
                continue;
            }

            // Calculate current discount percentage
            $currentDiscountPercent = (($originalPrice - $currentDiscountedPrice) / $originalPrice) * 100;

            // Compare with coupon value (for percentage coupons)
            if ($this->coupon->type === 'percentage' && $this->coupon->value > $currentDiscountPercent) {
                // Coupon is better - use original price for this item
                CartItem::where('id', $item->id)->update([
                    'total' => $originalPrice * $item->quantity,
                ]);
            } elseif ($this->coupon->type === 'fixed') {
                // For fixed coupons, calculate and compare actual discount amounts
                $currentDiscount = ($originalPrice - $currentDiscountedPrice) * $item->quantity;
                $additionsTotal = $item->cartItemAdditions->sum('price') * $item->quantity;
                $itemOriginalTotal = ($originalPrice * $item->quantity) + $additionsTotal;

                // Prorate fixed coupon across items based on original prices
                $tempSubTotal = $this->items->sum(function ($i) {
                    $combo = $i->productOptionCombination;
                    $price = $combo?->price ?? 0;
                    $additions = $i->cartItemAdditions->sum('price') * $i->quantity;

                    return ($price * $i->quantity) + $additions;
                });

                $couponDiscountForItem = $tempSubTotal > 0
                    ? ($itemOriginalTotal / $tempSubTotal) * $this->coupon->value
                    : 0;

                if ($couponDiscountForItem > $currentDiscount) {
                    // Coupon is better - use original price
                    CartItem::where('id', $item->id)->update([
                        'total' => $originalPrice * $item->quantity,
                    ]);
                }
                // If current discount is better, item already has the correct total
            }
        }
    }

    private function calculationRelations(): array
    {
        return [
            'items' => fn ($query) => $query,
            'items.cartItemAdditions' => fn ($query) => $query,
            'items.productOptionCombination' => fn ($query) => $query,
            'items.productOptionCombination.product' => fn ($query) => $query,
            'coupon' => fn ($query) => $query,
        ];
    }

    /**
     * Calculate coupon discount considering exclude_discounted_items and apply_highest_discount flags.
     * Handles product discounts and coupon priority rules.
     */
    public function calculateCouponDiscount(Coupon $coupon): float
    {
        $totalDiscount = 0;

        foreach ($this->items as $item) {
            $combination = $item->productOptionCombination;
            $originalPrice = $combination?->price ?? 0;

            $currentDiscountedPrice = $combination?->price_after_discount ?? $originalPrice;

            $itemHasDiscount = $originalPrice > $currentDiscountedPrice;
            $additionsTotal = $item->cartItemAdditions->sum('price') * $item->quantity;

            // exclude_discounted_items: Skip items that already have a product discount.
            if ($coupon->exclude_discounted_items && $itemHasDiscount) {
                continue;
            }

            // apply_highest_discount: Only apply coupon if it's better than product discount
            if ($coupon->apply_highest_discount && $itemHasDiscount) {
                // Calculate current product discount percentage
                $productDiscountPercent = (($originalPrice - $currentDiscountedPrice) / $originalPrice) * 100;

                if ($coupon->type === 'percentage') {
                    // If product discount is >= coupon percentage, skip this item
                    // The customer already has the better deal from the product discount
                    if ($productDiscountPercent >= $coupon->value) {
                        continue;
                    }
                } else {
                    // For fixed coupons, compare actual discount amounts
                    $productDiscountAmount = ($originalPrice - $currentDiscountedPrice) * $item->quantity;
                    $itemOriginalTotal = ($originalPrice * $item->quantity) + $additionsTotal;

                    // Prorate fixed coupon across items
                    $tempSubTotal = $this->items->sum(function ($i) {
                        $combo = $i->productOptionCombination;
                        $price = $combo?->price ?? 0;
                        $additions = $i->cartItemAdditions->sum('price') * $i->quantity;

                        return ($price * $i->quantity) + $additions;
                    });

                    $couponDiscountForItem = $tempSubTotal > 0
                        ? ($itemOriginalTotal / $tempSubTotal) * $coupon->value
                        : 0;

                    // If product discount is >= coupon discount, skip this item
                    if ($productDiscountAmount >= $couponDiscountForItem) {
                        continue;
                    }
                }
            }

            // Get the current item total (may be original price if apply_highest_discount reverted it)
            $itemCurrentTotal = $item->total + $additionsTotal;
            $couponDiscountForItem = 0;

            if ($coupon->type === 'percentage') {
                $couponDiscountForItem = ($itemCurrentTotal * $coupon->value) / 100;
            } else {
                // For fixed amount, prorate based on item's share of cart subtotal
                if ($this->sub_total > 0) {
                    $couponDiscountForItem = ($itemCurrentTotal / $this->sub_total) * $coupon->value;
                }
            }

            $totalDiscount += $couponDiscountForItem;
        }

        // Ensure discount doesn't exceed sub_total
        return min($totalDiscount, $this->sub_total);
    }

    protected function casts(): array
    {
        return ['sub_total' => 'decimal:2', 'total' => 'decimal:2', 'delivery_cost' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax' => 'decimal:2'];
    }

    private function applyStorePricing(): void
    {
        $pricing = Setting::pricingDefaults();
        $validCoupon = $this->coupon && $this->coupon->isValidForCart($this);
        $discount = $validCoupon ? $this->calculateCouponDiscount($this->coupon) : 0;
        $taxableTotal = max(0, (float) $this->sub_total - $discount);
        $this->delivery_cost = (float) $this->sub_total > 0 && ! ($validCoupon && $this->coupon->free_shipping) ? $pricing['delivery_cost'] : 0;
        $this->tax_rate = $pricing['tax_rate'];
        $this->tax = app(OrderPricingService::class)->includedTax($taxableTotal, $this->tax_rate);
        $this->total = round($taxableTotal + (float) $this->delivery_cost, 2);
    }

    protected static function booted(): void
    {
        static::saving(function (Cart $cart): void {
            if ($cart->exists) {
                $cart->load('items.cartItemAdditions', 'items.productOptionCombination');
                $cart->sub_total = $cart->items->sum(fn ($item) => $item->getTotalWithAdditions());
            }
            $cart->applyStorePricing();
        });
    }
}
