<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\City;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Services\Orders\PlaceOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Light (no 3D) checkout for the storefront bag: review items, apply a coupon, enter delivery
 * details and place the order through the same PlaceOrder service the admin uses.
 */
class CheckoutController extends Controller
{
    public function page(Request $request, string $locale): Response
    {
        app()->setLocale($locale);
        $settings = Setting::query()->where('scope', 'global')->first()?->data ?? [];

        return Inertia::render('Checkout', [
            'locale' => $locale,
            'currency' => store_currency_label(),
            'store' => [
                'name' => $settings['name'] ?? config('app.name', 'Lokal'),
                'logo' => ! empty($settings['transparent_logo']) ? Storage::disk('public')->url($settings['transparent_logo']) : null,
            ],
            'cart' => $this->payload($this->cart($request)),
            'cities' => City::where('is_active', true)
                ->with(['areas' => fn ($query) => $query->where('is_active', true)->orderBy('id')])
                ->orderBy('id')->get()
                ->map(fn ($city) => [
                    'id' => $city->id,
                    'name' => $city->name,
                    'areas' => $city->areas->map(fn ($area) => ['id' => $area->id, 'name' => $area->name])->values(),
                ])->values(),
            // Guests have no wallet balance, so the wallet method is left out here.
            'payments' => PaymentMethod::where('is_active', true)->where(fn ($query) => $query->whereNull('slug')->orWhere('slug', '!=', 'wallet'))
                ->orderBy('sort')->get()
                ->map(fn ($method) => [
                    'id' => $method->id, 'name' => $method->name, 'fee' => (float) $method->cod,
                    'details' => array_values(array_filter([$method->bank_name, $method->payment_number, $method->payment_account_holder])),
                ])->values(),
        ]);
    }

    /** Change a line's quantity (0 removes it), within stock and the per-order limit. */
    public function update(Request $request, int $item): JsonResponse
    {
        $this->useLocale($request);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:50']]);
        $cart = $this->cart($request);
        abort_unless($cart, 404);
        $line = $cart->items()->with('productOptionCombination.product')->findOrFail($item);

        if ($data['quantity'] === 0) {
            $line->forceDelete();
        } else {
            $combination = $line->productOptionCombination;
            $product = $combination?->product;
            abort_unless($product && $product->canBePurchased($combination), 422, __('This option is no longer available.'));
            $stock = $product->availableQuantity($combination);
            abort_if($stock !== null && $data['quantity'] > $stock, 422, __('Only :count left in this size.', ['count' => $stock]));
            $max = $combination->max_num_in_order ?: $product->max_num_in_order;
            abort_if($max && $data['quantity'] > $max, 422, __('You can add up to :max of this item.', ['max' => $max]));
            $line->update(['quantity' => $data['quantity'], 'total' => (float) $line->price_after_discount * $data['quantity']]);
        }
        $cart->recalculateTotals();

        return response()->json($this->payload($this->cart($request)));
    }

    public function coupon(Request $request): JsonResponse
    {
        $this->useLocale($request);
        $data = $request->validate(['code' => ['nullable', 'string', 'max:60']]);
        $cart = $this->cart($request);
        abort_unless($cart, 404);
        if (blank($data['code'] ?? null)) {
            $cart->coupon_id = null;
        } else {
            $coupon = Coupon::where('code', $data['code'])->first();
            $cart->setRelation('coupon', $coupon);
            abort_unless($coupon && $coupon->validationFailureForCart($cart) === null, 422, __('This coupon is not valid for your bag.'));
            $cart->coupon_id = $coupon->id;
        }
        $cart->save();
        $cart->recalculateTotals();

        return response()->json($this->payload($this->cart($request)));
    }

    public function place(Request $request, PlaceOrder $placeOrder): JsonResponse
    {
        $this->useLocale($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9 ]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'city_id' => ['required', 'integer'],
            'area_id' => ['required', 'integer'],
            'street_name' => ['required', 'string', 'max:190'],
            'building_name' => ['nullable', 'string', 'max:60'],
            'floor_number' => ['nullable', 'string', 'max:20'],
            'apartment_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method_id' => ['required', 'integer'],
        ]);
        abort_if(PaymentMethod::whereKey($data['payment_method_id'])->value('slug') === 'wallet', 422, __('Choose another payment method.'));
        $cart = $this->cart($request);
        abort_unless($cart && $cart->items()->exists(), 422, __('Your bag is empty.'));
        $city = City::where('is_active', true)->findOrFail($data['city_id']);
        $area = $city->areas()->where('is_active', true)->findOrFail($data['area_id']);

        $order = DB::transaction(function () use ($data, $cart, $city, $area, $placeOrder) {
            $phone = preg_replace('/\s+/', '', $data['phone']);
            $customer = Customer::withTrashed()->firstOrCreate(['phone' => $phone], ['full_name' => $data['name'], 'is_active' => true]);
            abort_unless($customer->is_active && ! $customer->trashed(), 422, __('This phone number cannot place orders. Please contact the store.'));
            $customer->full_name = $data['name'];
            if (! empty($data['email']) && ! Customer::where('email', $data['email'])->whereKeyNot($customer->id)->exists()) {
                $customer->email = $data['email'];
            }
            $customer->save();

            $address = Address::create([
                'customer_id' => $customer->id, 'country_id' => $city->country_id ?? Country::where('is_active', true)->orderBy('sort')->value('id'), 'city_id' => $city->id, 'area_id' => $area->id,
                'street_name' => $data['street_name'], 'building_name' => $data['building_name'] ?? null,
                'floor_number' => $data['floor_number'] ?? null, 'apartment_number' => $data['apartment_number'] ?? null,
            ]);

            $order = $placeOrder->handle([
                'customer_id' => $customer->id,
                'address_id' => $address->id,
                'payment_method_id' => $data['payment_method_id'],
                'notes' => $data['notes'] ?? null,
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
        $request->session()->forget('cart_token');

        return response()->json(['invoice' => $order->invoice_number, 'total' => (float) $order->total]);
    }

    /** JSON calls carry the page language (?locale=ar) so names and messages match the page. */
    private function useLocale(Request $request): void
    {
        if (in_array($request->query('locale'), ['en', 'ar'], true)) {
            app()->setLocale($request->query('locale'));
        }
    }

    private function cart(Request $request): ?Cart
    {
        $token = $request->session()->get('cart_token');

        return $token ? Cart::where('session_id', $token)->whereNull('customer_id')->first() : null;
    }

    /** Everything the checkout page shows about the bag. */
    private function payload(?Cart $cart): array
    {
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
                $options = $variant?->combinations->map(fn ($link) => $link->productOption?->option)->filter() ?? collect();
                $color = $options->first(fn ($option) => $option->type === 'color');
                $size = $options->first(fn ($option) => $option->type !== 'color');
                $image = $variant?->image ?: $product?->image;
                $stock = $product?->availableQuantity($variant);
                $max = $variant?->max_num_in_order ?: $product?->max_num_in_order;

                return [
                    'id' => $item->id,
                    'name' => $product?->name ?? __('Unavailable item'),
                    'image' => $image ? Storage::disk('public')->url($image) : null,
                    'color' => $color ? ['name' => $color->name, 'hex' => $color->value] : null,
                    'size' => $size?->name,
                    'price' => (float) $item->price_after_discount,
                    'was' => (float) $item->price > (float) $item->price_after_discount ? (float) $item->price : null,
                    'quantity' => (int) $item->quantity,
                    'total' => (float) $item->total,
                    'max' => collect([$stock, $max ?: null, 50])->filter(fn ($value) => $value !== null)->min(),
                ];
            })->values(),
            'count' => (int) $cart->items->sum('quantity'),
            'subtotal' => (float) $cart->sub_total,
            'discount' => round((float) $discount, 2),
            'delivery' => (float) $cart->delivery_cost,
            'tax' => (float) $cart->tax,
            'total' => (float) $cart->total,
            'coupon' => $cart->coupon && $discount > 0 ? $cart->coupon->code : null,
        ];
    }
}
