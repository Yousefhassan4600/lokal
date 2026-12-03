<?php

namespace App\Support\Storefront;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\ProductOptionCombination;
use App\Services\Orders\PlaceOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The shopper's bag: one guest cart per browser session (token kept in the session).
 * Used by the Livewire storefront components; every problem is a ValidationException on `bag`.
 */
class Bag
{
    public static function cart(bool $create = false): ?Cart
    {
        $token = session('cart_token');
        if (! $token && ! $create) {
            return null;
        }
        if (! $token) {
            $token = (string) Str::uuid();
            session()->put('cart_token', $token);
        }

        return $create
            ? Cart::firstOrCreate(['session_id' => $token, 'customer_id' => null])
            : Cart::where('session_id', $token)->whereNull('customer_id')->first();
    }

    public static function count(): int
    {
        $token = session('cart_token');

        return $token
            ? (int) CartItem::whereHas('cart', fn ($query) => $query->where('session_id', $token)->whereNull('customer_id'))->sum('quantity')
            : 0;
    }

    /** Add one size/colour combination (or raise its quantity) within stock and order limits. Returns the new piece count. */
    public static function add(int $combinationId, int $quantity = 1): int
    {
        $combination = ProductOptionCombination::with('product')->find($combinationId);
        $product = $combination?->product;
        self::fail(! $product || ! $product->canBePurchased($combination), __('This option is not available right now.'));

        DB::transaction(function () use ($combination, $product, $quantity) {
            $cart = self::cart(true);
            $item = $cart->items()->where('product_option_combination_id', $combination->id)->first();
            $total = (int) ($item?->quantity ?? 0) + $quantity;
            self::checkLimits($product, $combination, $total);

            $price = (float) ($combination->price ?? $product->price);
            $effective = (float) ($combination->price_after_discount ?: $price);
            $values = ['product_id' => $product->id, 'quantity' => $total, 'price' => $price, 'price_after_discount' => $effective, 'total' => $effective * $total];
            $item ? $item->update($values) : $cart->items()->create($values + ['product_option_combination_id' => $combination->id]);
            $cart->recalculateTotals();
        });

        return self::count();
    }

    /** Change a line's quantity; 0 removes it. */
    public static function setQuantity(int $itemId, int $quantity): void
    {
        $cart = self::cart();
        $line = $cart?->items()->with('productOptionCombination.product')->find($itemId);
        if (! $line) {
            return;
        }
        if ($quantity <= 0) {
            $line->forceDelete();
        } else {
            $combination = $line->productOptionCombination;
            $product = $combination?->product;
            self::fail(! $product || ! $product->canBePurchased($combination), __('This option is no longer available.'));
            self::checkLimits($product, $combination, $quantity);
            $line->update(['quantity' => $quantity, 'total' => (float) $line->price_after_discount * $quantity]);
        }
        $cart->recalculateTotals();
    }

    public static function applyCoupon(?string $code): void
    {
        $cart = self::cart();
        if (! $cart) {
            return;
        }
        if (blank($code)) {
            $cart->coupon_id = null;
        } else {
            $coupon = Coupon::where('code', trim($code))->first();
            $cart->setRelation('coupon', $coupon);
            self::fail(! $coupon || $coupon->validationFailureForCart($cart) !== null, __('This coupon is not valid for your bag.'));
            $cart->coupon_id = $coupon->id;
        }
        $cart->save();
        $cart->recalculateTotals();
    }

    /** Everything the checkout shows about the bag. */
    public static function summary(): array
    {
        $cart = self::cart();
        if (! $cart) {
            return ['items' => [], 'count' => 0, 'subtotal' => 0, 'discount' => 0, 'delivery' => 0, 'tax' => 0, 'total' => 0, 'coupon' => null];
        }
        $cart->load(['coupon', 'items' => fn ($query) => $query->orderBy('id'),
            'items.productOptionCombination.product', 'items.productOptionCombination.combinations.productOption.option']);
        $discount = $cart->coupon && $cart->coupon->isValidForCart($cart) ? $cart->calculateCouponDiscount($cart->coupon) : 0;

        return [
            'items' => $cart->items->map(function (CartItem $item) {
                $variant = $item->productOptionCombination;
                $product = $variant?->product;
                $stock = $product?->availableQuantity($variant);
                $max = $variant?->max_num_in_order ?: $product?->max_num_in_order;

                return [
                    'id' => $item->id,
                    ...StoreData::item($variant, $product),
                    'price' => (float) $item->price_after_discount,
                    'was' => (float) $item->price > (float) $item->price_after_discount ? (float) $item->price : null,
                    'quantity' => (int) $item->quantity,
                    'total' => (float) $item->total,
                    'max' => (int) collect([$stock, $max ?: null, 50])->filter(fn ($value) => $value !== null)->min(),
                ];
            })->values()->all(),
            'count' => (int) $cart->items->sum('quantity'),
            'subtotal' => (float) $cart->sub_total,
            'discount' => round((float) $discount, 2),
            'delivery' => (float) $cart->delivery_cost,
            'tax' => (float) $cart->tax,
            'total' => (float) $cart->total,
            'coupon' => $cart->coupon && $discount > 0 ? $cart->coupon->code : null,
        ];
    }

    /** Payment methods a shopper can pick (guests have no wallet balance). */
    public static function payments(): array
    {
        return PaymentMethod::where('is_active', true)->where(fn ($query) => $query->whereNull('slug')->orWhere('slug', '!=', 'wallet'))
            ->orderBy('sort')->get()
            ->map(fn ($method) => [
                'id' => $method->id, 'name' => $method->name, 'fee' => (float) $method->cod,
                'details' => array_values(array_filter([$method->bank_name, $method->payment_number, $method->payment_account_holder])),
            ])->values()->all();
    }

    /** Turn the bag into an order for this customer, delivered to one of their saved addresses. */
    public static function place(Customer $customer, ?int $addressId, ?int $paymentId, ?string $notes): Order
    {
        $cart = self::cart();
        self::fail(! $cart || ! $cart->items()->exists(), __('Your bag is empty.'));
        $address = $addressId ? $customer->addresses()->find($addressId) : null;
        if (! $address) {
            throw ValidationException::withMessages(['addressId' => __('Choose a delivery address.')]);
        }
        $method = $paymentId ? PaymentMethod::where('is_active', true)->find($paymentId) : null;
        self::fail(! $method || $method->slug === 'wallet', __('Choose another payment method.'));

        $order = DB::transaction(function () use ($cart, $customer, $address, $method, $notes) {
            $order = app(PlaceOrder::class)->handle([
                'customer_id' => $customer->id,
                'address_id' => $address->id,
                'payment_method_id' => $method->id,
                'notes' => $notes ?: null,
                'coupon_id' => $cart->coupon_id,
                'ordered_from' => 'website',
                'items' => $cart->items()->get()->map(fn (CartItem $item) => [
                    'product_option_combination_id' => $item->product_option_combination_id,
                    'quantity' => (int) $item->quantity,
                ])->all(),
            ]);
            $cart->items()->forceDelete();
            $cart->forceDelete();

            return $order;
        });
        session()->forget('cart_token');

        return $order;
    }

    private static function checkLimits($product, $combination, int $quantity): void
    {
        $stock = $product->availableQuantity($combination);
        self::fail($stock !== null && $quantity > $stock, __('Only :count left in this size.', ['count' => $stock]));
        $max = $combination->max_num_in_order ?: $product->max_num_in_order;
        self::fail($max && $quantity > $max, __('You can add up to :max of this item.', ['max' => $max]));
    }

    private static function fail(bool $condition, string $message): void
    {
        if ($condition) {
            throw ValidationException::withMessages(['bag' => $message]);
        }
    }
}
