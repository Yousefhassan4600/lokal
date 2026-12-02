<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Coupon extends Model
{
    use HasFactory, HasTranslations, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'name',
        'code',
        'description',
        'image',
        'type',
        'value',
        'starts_at',
        'expires_at',
        'minimum_amount',
        'num_of_uses',
        'num_of_uses_per_user',
        'is_active',
        'apply_highest_discount',
        'exclude_discounted_items',
        'free_shipping',
        'is_home_screen',
        'deleted_by',
    ];

    public array $translatable = ['name', 'description'];

    protected $casts = [
        'starts_at' => 'date',
        'expires_at' => 'date',
        'is_active' => 'boolean',
        'apply_highest_discount' => 'boolean',
        'exclude_discounted_items' => 'boolean',
        'free_shipping' => 'boolean',
        'is_home_screen' => 'boolean',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function isValidForCart(Cart $cart): bool
    {
        return $this->isValid($cart->sub_total, $cart->customer_id);
    }

    public function isValid(float $amount, ?int $customerId = null): bool
    {
        return $this->validationFailure($amount, $customerId) === null;
    }

    /**
     * @return array{reason: string, value?: mixed}|null
     */
    public function validationFailureForCart(Cart $cart): ?array
    {
        return $this->validationFailure((float) $cart->sub_total, $cart->customer_id);
    }

    /**
     * @return array{reason: string, value?: mixed}|null
     */
    public function validationFailure(float $amount, ?int $customerId = null): ?array
    {
        $now = now();

        if (! $this->is_active) {
            return ['reason' => 'inactive'];
        }

        if ($this->starts_at && $this->starts_at->gt($now)) {
            return ['reason' => 'not_started', 'value' => $this->starts_at];
        }

        if ($this->expires_at && $this->expires_at->endOfDay()->lt($now)) {
            return ['reason' => 'expired', 'value' => $this->expires_at];
        }

        if ($this->minimum_amount && $amount < $this->minimum_amount) {
            return ['reason' => 'minimum_amount', 'value' => (float) $this->minimum_amount];
        }

        if ($this->num_of_uses !== null && $this->orders()->count() >= $this->num_of_uses) {
            return ['reason' => 'usage_limit'];
        }

        if ($this->num_of_uses_per_user !== null && $this->num_of_uses_per_user <= 0) {
            return ['reason' => 'customer_usage_limit'];
        }

        if ($customerId && $this->num_of_uses_per_user !== null) {
            $userUses = $this->orders()->where('customer_id', $customerId)->count();
            if ($userUses >= $this->num_of_uses_per_user) {
                return ['reason' => 'customer_usage_limit'];
            }
        }

        return null;
    }

    public function scopeCurrentlyValid(Builder $query, ?int $customerId = null): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('starts_at')
                ->orWhere('starts_at', '<=', $now))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', $now->toDateString()))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('num_of_uses')
                ->orWhereRaw('num_of_uses > (
                    SELECT COUNT(*)
                    FROM orders
                    WHERE orders.coupon_id = coupons.id
                        AND orders.deleted_at IS NULL
                )'))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('num_of_uses_per_user')
                ->orWhere('num_of_uses_per_user', '>', 0))
            ->when($customerId, fn (Builder $query): Builder => $query
                ->where(fn (Builder $query): Builder => $query
                    ->whereNull('num_of_uses_per_user')
                    ->orWhereRaw('num_of_uses_per_user > (
                        SELECT COUNT(*)
                        FROM orders
                        WHERE orders.coupon_id = coupons.id
                            AND orders.customer_id = ?
                            AND orders.deleted_at IS NULL
                    )', [$customerId])));
    }
}
