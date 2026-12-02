<?php

namespace App\Models;

use App\Enums\OrderKind;
use App\Models\Traits\SoftDeletesWithUser;
use App\Support\Orders\OrderAddressSnapshot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, SoftDeletes, SoftDeletesWithUser;

    protected $attributes = [
        'is_store_pickup' => false,

    ];

    protected $fillable = [
        'customer_id',
        'address_id',
        'address_snapshot',
        'is_store_pickup',
        'coupon_id',
        'cart_id',
        'parent_order_id',
        'payment_method_id',
        'cod',
        'tax',
        'tax_rate',
        'sub_total',
        'total',
        'coupon_discount',
        'ordered_from',
        'is_paid',
        'transfer_image',
        'paid_from_wallet',
        'type',
        'kind',
        'delivery_cost',
        'customer_rating',
        'customer_review',
        'notes',
    ];

    protected $casts = [
        'is_paid' => 'boolean',

        'is_store_pickup' => 'boolean',

        'kind' => OrderKind::class,
        'sub_total' => 'decimal:2',
        'total' => 'decimal:2',
        'tax' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'cod' => 'decimal:2',
        'delivery_cost' => 'decimal:2',
        'paid_from_wallet' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'address_snapshot' => 'array',
    ];

    protected $appends = [
        'sub_total_without_tax',
        'delivery_cost_without_tax',
        'vat',
        'total_without_tax',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class)->withTrashed();
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function orderStatuses()
    {
        return $this->hasMany(OrderStatus::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(OrderReview::class);
    }

    public function getTotalQuantityAttribute()
    {
        return $this->orderItems()->sum('quantity');
    }

    public function parentOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'parent_order_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Order::class, 'parent_order_id');
    }

    public function returns(): HasMany
    {
        return $this->children()->where('kind', OrderKind::return);
    }

    public function replacements(): HasMany
    {
        return $this->children()->where('kind', OrderKind::replacement);
    }

    public function getAmountDueAttribute(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid_from_wallet, 2));
    }

    public function getSubtotalWithoutTaxAttribute(): float
    {
        return max(0, (float) $this->sub_total - (float) ($this->tax ?? 0));
    }

    public function getDeliveryCostWithoutTaxAttribute(): float
    {
        return (float) ($this->delivery_cost ?? 0);
    }

    public function getVatAttribute(): float
    {
        return (float) ($this->tax ?? 0);
    }

    public function getTotalWithoutTaxAttribute(): float
    {
        return max(0, (float) $this->total - (float) ($this->tax ?? 0));
    }

    public function status()
    {
        return $this->hasOne(OrderStatus::class)->latestOfMany();
    }

    public function deliveredStatus(): HasOne
    {
        return $this->hasOne(OrderStatus::class)

            ->ofMany(
                ['created_at' => 'max', 'id' => 'max'],
                fn(Builder $query): Builder => $query->whereHas('orderStatusType', fn(Builder $query): Builder => $query

                    ->where('slug', 'delivered')),
            );
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function address()
    {
        return $this->belongsTo(Address::class)->withTrashed();
    }

    public function deliveryAddress(): ?Address
    {
        if ($this->address_snapshot !== null) {
            return OrderAddressSnapshot::toAddress($this->address_snapshot);
        }

        return $this->address;
    }

    public function deliveryCustomer(): ?Customer
    {
        if ($this->address_snapshot !== null) {
            return OrderAddressSnapshot::toCustomer($this->address_snapshot);
        }

        return $this->customer;
    }

    public function deliveryPolicyUrl(): Attribute
    {
        return new Attribute(
            get: function ($value) {
                if ($value) {
                    return $value;
                }

                return null;
            }
        );
    }

    public function returnPolicyUrl(): Attribute
    {
        return new Attribute(
            get: function ($value) {
                if ($value) {
                    return $value;
                }

                return null;
            }
        );
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->invoice_number ??= 'LOK-' . strtoupper((string) Str::ulid());
            if ($order->address_id && ! $order->address_snapshot) {
                $order->address_snapshot = $order->address ? OrderAddressSnapshot::fromAddress($order->address) : null;
            }
        });
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function isReturnRequestWindowOpen(OrderKind $kind): bool
    {
        if (! in_array($kind, [OrderKind::return, OrderKind::replacement], true)) {
            return false;
        }

        $store = Setting::current();
        $deliveredAt = $this->deliveredStatus?->created_at;
        $isEnabled = (bool) ($kind === OrderKind::return
            ? $store?->has_return_policy
            : $store?->has_replacement_policy);
        $allowedDays = (int) ($kind === OrderKind::return
            ? $store?->return_days
            : $store?->replace_days);

        if (! $isEnabled || ! $deliveredAt) {
            return false;
        }

        return $allowedDays <= 0 || $deliveredAt->copy()->addDays($allowedDays)->gte(now());
    }

    public function invoiceUrl(): string
    {
        return URL::temporarySignedRoute('order.receipt', now()->addDays(7), [
            'order' => $this->getKey(),
            'locale' => app()->getLocale(),
        ]);
    }

    public function thermalReceiptUrl(): string
    {
        return URL::temporarySignedRoute('order.thermal-receipt', now()->addDays(7), [
            'order' => $this->getKey(),
            'locale' => app()->getLocale(),
        ]);
    }
}
