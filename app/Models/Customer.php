<?php

namespace App\Models;

use App\Models\Traits\SoftDeletesWithUser;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Customer extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, SoftDeletesWithUser;

    protected $fillable = [
        'first_name',
        'last_name',
        'full_name',
        'email',
        'phone',
        'image',
        'password',
        'dial_code',
        'is_active',
        'group_id',
        'phone_verified',
        'profile_completed',
        'terms_accepted',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
            'phone_verified' => 'boolean',
            'profile_completed' => 'boolean',
            'terms_accepted' => 'boolean',
        ];
    }

    public function group()
    {
        return $this->belongsTo(Group::class)->where('is_active', true)->where('type', 'clients');
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value, array $attributes): string => filled($value)
                ? trim($value)
                : trim(implode(' ', array_filter([
                    $attributes['first_name'] ?? null,
                    $attributes['last_name'] ?? null,
                ], fn ($name): bool => filled($name)))),
            set: fn (string $value): array => [
                'full_name' => trim($value),
                'first_name' => trim($value),
                'last_name' => null,
            ],
        );
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            if (! $customer->isDirty('full_name') && $customer->isDirty(['first_name', 'last_name'])) {
                $customer->setRawAttributes([
                    ...$customer->getAttributes(),
                    'full_name' => trim(implode(' ', array_filter([
                        $customer->first_name,
                        $customer->last_name,
                    ], fn ($name): bool => filled($name)))),
                ]);
            }
        });
    }

    public function getFullNameWithPhoneAttribute()
    {
        return $this->full_name.' - '.$this->phone;
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress()
    {
        return $this->hasOne(Address::class)->where('is_default', true);
    }

    public function wishlist()
    {
        return $this->hasMany(CustomerWishList::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    public function abandonedCart()
    {
        return $this->hasOne(Cart::class)->whereDoesntHave('order')->where('total', '>', 0)->latestOfMany('updated_at');
    }

    public function usedCoupons()
    {
        return $this->hasMany(Order::class)->whereNotNull('coupon_id');
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function walletTransactions()
    {
        return $this->hasManyThrough(WalletTransaction::class, Wallet::class);
    }

    public function getLastOrderDateAttribute()
    {
        if (array_key_exists('last_order_at', $this->attributes)) {
            return $this->attributes['last_order_at'];
        }

        return $this->orders()->latest()->value('created_at');
    }

    public function getTotalOrderPriceAttribute()
    {
        if (array_key_exists('orders_sum_total', $this->attributes)) {
            return $this->attributes['orders_sum_total'];
        }

        return $this->orders()->sum('total');
    }

    public function getOrdersCountAttribute()
    {
        if (array_key_exists('orders_count', $this->attributes)) {
            return $this->attributes['orders_count'];
        }

        return $this->orders()->count();
    }
}
