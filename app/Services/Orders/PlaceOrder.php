<?php

namespace App\Services\Orders;

use App\Actions\Orders\OrderPricingService;
use App\Enums\StockReason;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusType;
use App\Models\PaymentMethod;
use App\Models\ProductAddition;
use App\Models\ProductOptionCombination;
use App\Models\Setting;
use App\Models\StockTransaction;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public function handle(array $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            $customer = Customer::where('is_active', true)->findOrFail($data['customer_id']);
            $method = PaymentMethod::where('is_active', true)->findOrFail($data['payment_method_id']);
            if (! empty($data['address_id'])) {
                Address::where('customer_id', $customer->id)->findOrFail($data['address_id']);
            }
            if (empty($data['items'])) {
                throw ValidationException::withMessages(['items' => __('Add at least one product.')]);
            }
            $order = Order::create([
                'customer_id' => $customer->id, 'address_id' => $data['address_id'] ?? null,
                'payment_method_id' => $method->id, 'notes' => $data['notes'] ?? null,
                'ordered_from' => $data['ordered_from'] ?? 'admin', 'kind' => 'sale', 'is_store_pickup' => (bool) ($data['is_store_pickup'] ?? false),
                'is_paid' => false, 'sub_total' => 0, 'total' => 0,
            ]);
            $subtotal = 0;
            foreach ($data['items'] as $row) {
                $variant = ProductOptionCombination::with('product')->lockForUpdate()->findOrFail($row['product_option_combination_id']);
                $product = $variant->product;
                $quantity = (int) ($row['quantity'] ?? 0);
                if ($quantity < 1 || (float) $row['quantity'] !== (float) $quantity || ! $product?->canBePurchased($variant)) {
                    throw ValidationException::withMessages(['items' => __('Select an available product and a positive whole quantity.')]);
                }
                $stock = $product->quantity_level === 'options' ? $variant : $product->newQuery()->lockForUpdate()->findOrFail($product->id);
                if (($stock->quantity !== null && $stock->quantity < $quantity) || ($stock->max_num_in_order && $quantity > $stock->max_num_in_order)) {
                    throw ValidationException::withMessages(['items' => __('Requested quantity exceeds available stock or the order limit.')]);
                }
                $price = (float) ($variant->price_after_discount ?? $variant->price ?? $product->price);
                $item = $order->orderItems()->create(['product_id' => $product->id, 'product_option_combination_id' => $variant->id, 'price' => $variant->price ?? $price, 'final_price' => $price, 'quantity' => $quantity, 'cost_price' => $variant->cost_price ?? 0, 'sub_total' => round($price * $quantity, 2), 'total' => round($price * $quantity, 2)]);
                foreach (array_unique($row['addition_ids'] ?? []) as $id) {
                    $addition = ProductAddition::where('product_id', $product->id)->findOrFail($id);
                    $item->orderItemAdditions()->create(['product_addition_id' => $addition->id, 'price' => $addition->price ?? 0]);
                }
                $subtotal += $item->getTotalWithAdditions();
                $before = $stock->quantity;
                if ($before !== null) {
                    $stock->decrement('quantity', $quantity);
                }
                StockTransaction::create(['product_id' => $product->id, 'product_option_combination_id' => $variant->id, 'quantity_before' => $before, 'quantity_delta' => -$quantity, 'quantity_after' => $before === null ? null : $before - $quantity, 'reason' => StockReason::order_placed, 'order_item_id' => $item->id, 'user_id' => auth()->id(), 'source_type' => Order::class, 'source_id' => $order->id]);
            }
            $discount = 0;
            if (! empty($data['coupon_id'])) {
                $coupon = Coupon::lockForUpdate()->findOrFail($data['coupon_id']);
                if (! $coupon->isValid($subtotal, $customer->id)) {
                    throw ValidationException::withMessages(['coupon_id' => __('This coupon is not valid for this order.')]);
                }
                // Reuse Storly coupon rules, including discounted-item exclusions and highest-discount preference.
                $cart = new Cart(['customer_id' => $customer->id, 'sub_total' => $subtotal]);
                $cart->setRelation('items', $order->orderItems()->with('productOptionCombination', 'orderItemAdditions')->get()->map(function ($item) {
                    $line = new CartItem(['quantity' => $item->quantity, 'total' => $item->total, 'price' => $item->price]);
                    $line->setRelation('productOptionCombination', $item->productOptionCombination);
                    $line->setRelation('cartItemAdditions', $item->orderItemAdditions);

                    return $line;
                }));
                $discount = $cart->calculateCouponDiscount($coupon);
                $order->coupon_id = $coupon->id;
                CouponRedemption::create(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'customer_id' => $customer->id, 'discount_amount' => $discount]);
            }
            $pricing = Setting::pricingDefaults();
            $delivery = $order->is_store_pickup || ($coupon->free_shipping ?? false) ? 0 : $pricing['delivery_cost'];
            $taxRate = $pricing['tax_rate'];
            $tax = app(OrderPricingService::class)->includedTax(max(0, $subtotal - $discount), $taxRate);
            $total = round($subtotal - $discount + $delivery + (float) $method->cod, 2);
            $walletAmount = max(0, (float) ($data['paid_from_wallet'] ?? 0));
            if ($walletAmount > 0) {
                $wallet = Wallet::where('customer_id', $customer->id)->lockForUpdate()->first();
                if (! $wallet || $walletAmount > $total || $walletAmount > $wallet->balance) {
                    throw ValidationException::withMessages(['paid_from_wallet' => __('Insufficient wallet balance or amount exceeds order total.')]);
                }
                $wallet->decrement('balance', $walletAmount);
                WalletTransaction::create(['wallet_id' => $wallet->id, 'customer_id' => $customer->id, 'type' => 'withdrawal', 'amount' => $walletAmount, 'description' => 'Order '.$order->invoice_number, 'source_type' => Order::class, 'source_id' => $order->id]);
            }
            $order->fill(['sub_total' => $subtotal, 'coupon_discount' => $discount, 'delivery_cost' => $delivery, 'tax_rate' => $taxRate, 'tax' => $tax, 'cod' => $method->cod, 'total' => $total, 'paid_from_wallet' => $walletAmount])->save();
            if ($status = OrderStatusType::where('is_active', true)->orderBy('sort')->first()) {
                $order->orderStatuses()->create(['order_status_type_id' => $status->id]);
            }
            if ($data['is_paid'] ?? false) {
                app(RecordPayment::class)->handle($order);
            }

            return $order->fresh(['orderItems', 'orderStatuses']);
        });
    }
}
