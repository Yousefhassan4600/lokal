<?php

namespace App\Http\Controllers;

use App\Enums\AddressTypes;
use App\Models\Address;
use App\Models\City;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Order;
use App\Support\Storefront\StoreData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Shopper account: profile, saved addresses and orders (light pages, no 3D). */
class AccountController extends Controller
{
    public function page(Request $request, string $locale): Response
    {
        app()->setLocale($locale);
        $customer = $this->customer();
        $orders = $customer->orders()
            ->with(['status.orderStatusType', 'orderItems.productOptionCombination.product'])
            ->latest('id')->limit(50)->get();

        return Inertia::render('Account', [
            'locale' => $locale,
            'currency' => store_currency_label(),
            'store' => StoreData::store(),
            'tab' => in_array($request->query('tab'), ['profile', 'addresses', 'orders'], true) ? $request->query('tab') : 'orders',
            'customer' => StoreData::customer($customer),
            'addresses' => StoreData::addresses($customer),
            'cities' => StoreData::cities(),
            'orders' => $orders->map(fn (Order $order) => [
                'id' => $order->id,
                'invoice' => $order->invoice_number,
                'date' => $order->created_at?->translatedFormat('j M Y'),
                'total' => (float) $order->total,
                'status' => $order->status?->orderStatusType?->name,
                'slug' => $order->status?->orderStatusType?->slug,
                'count' => (int) $order->orderItems->sum('quantity'),
                'images' => $order->orderItems->take(3)->map(fn ($item) => StoreData::item($item->productOptionCombination, $item->product)['image'])->filter()->values(),
            ])->values(),
        ]);
    }

    public function order(Request $request, string $locale, int $order): Response
    {
        app()->setLocale($locale);
        $order = $this->customer()->orders()
            ->with(['paymentMethod', 'orderStatuses' => fn ($query) => $query->with('orderStatusType')->oldest('id'),
                'orderItems.product', 'orderItems.productOptionCombination.combinations.productOption.option'])
            ->findOrFail($order);
        $address = $order->deliveryAddress();

        return Inertia::render('Order', [
            'locale' => $locale,
            'currency' => store_currency_label(),
            'store' => StoreData::store(),
            'order' => [
                'invoice' => $order->invoice_number,
                'date' => $order->created_at?->translatedFormat('j M Y, g:i A'),
                'status' => $order->orderStatuses->last()?->orderStatusType?->name,
                'slug' => $order->orderStatuses->last()?->orderStatusType?->slug,
                'history' => $order->orderStatuses->map(fn ($status) => [
                    'name' => $status->orderStatusType?->name,
                    'at' => $status->created_at?->translatedFormat('j M, g:i A'),
                ])->values(),
                'items' => $order->orderItems->map(fn ($item) => [
                    ...StoreData::item($item->productOptionCombination, $item->product),
                    'quantity' => (int) $item->quantity,
                    'price' => (float) $item->final_price,
                    'total' => (float) $item->total,
                ])->values(),
                'address' => $address ? StoreData::address($address) : null,
                'payment' => $order->paymentMethod?->name,
                'paid' => (bool) $order->is_paid,
                'notes' => $order->notes,
                'subtotal' => (float) $order->sub_total,
                'discount' => (float) $order->coupon_discount,
                'delivery' => (float) $order->delivery_cost,
                'fee' => (float) $order->cod,
                'tax' => (float) $order->tax,
                'total' => (float) $order->total,
            ],
        ]);
    }

    public function profile(Request $request): RedirectResponse
    {
        $customer = $this->customer();
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:160', Rule::unique('customers', 'email')->ignore($customer->id)],
        ]);
        $customer->fill([...$data, 'profile_completed' => true])->save();

        // Sent here from checkout to finish the profile? Go back there.
        if ($request->session()->has('url.intended')) {
            return redirect()->intended('/'.$this->locale($request).'/account');
        }

        return back()->with('status', __('Profile saved.'));
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $customer = $this->customer();
        $data = $this->addressData($request);
        DB::transaction(function () use ($customer, $data) {
            $first = ! $customer->addresses()->exists();
            if ($data['is_default'] || $first) {
                $customer->addresses()->update(['is_default' => false]);
            }
            $customer->addresses()->create([...$data, 'is_default' => $data['is_default'] || $first]);
        });

        return back()->with('status', __('Address saved.'));
    }

    public function updateAddress(Request $request, int $address): RedirectResponse
    {
        $customer = $this->customer();
        $model = $customer->addresses()->findOrFail($address);
        $data = $this->addressData($request);
        DB::transaction(function () use ($customer, $model, $data) {
            if ($data['is_default']) {
                $customer->addresses()->whereKeyNot($model->id)->update(['is_default' => false]);
            }
            $model->update([...$data, 'is_default' => $data['is_default'] || $model->is_default]);
        });

        return back()->with('status', __('Address updated.'));
    }

    public function defaultAddress(Request $request, int $address): RedirectResponse
    {
        $customer = $this->customer();
        $model = $customer->addresses()->findOrFail($address);
        DB::transaction(function () use ($customer, $model) {
            $customer->addresses()->update(['is_default' => false]);
            $model->update(['is_default' => true]);
        });

        return back();
    }

    public function destroyAddress(Request $request, int $address): RedirectResponse
    {
        $customer = $this->customer();
        $model = $customer->addresses()->findOrFail($address);
        $wasDefault = $model->is_default;
        $model->delete();
        if ($wasDefault) {
            $customer->addresses()->latest('id')->first()?->update(['is_default' => true]);
        }

        return back()->with('status', __('Address removed.'));
    }

    private function addressData(Request $request): array
    {
        $this->locale($request);
        $data = $request->validate([
            'city_id' => ['required', 'integer'],
            'area_id' => ['required', 'integer'],
            'street_name' => ['required', 'string', 'max:190'],
            'building_name' => ['nullable', 'string', 'max:60'],
            'floor_number' => ['nullable', 'string', 'max:20'],
            'apartment_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:300'],
            'type' => ['nullable', Rule::in(AddressTypes::values())],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $city = City::where('is_active', true)->find($data['city_id']);
        if (! $city) {
            throw \Illuminate\Validation\ValidationException::withMessages(['city_id' => __('Choose a city.')]);
        }
        if (! $city->areas()->where('is_active', true)->whereKey($data['area_id'])->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['area_id' => __('Choose an area in this city.')]);
        }

        return [
            'country_id' => $city->country_id ?? Country::where('is_active', true)->orderBy('sort')->value('id'),
            'city_id' => $city->id,
            'area_id' => (int) $data['area_id'],
            'street_name' => $data['street_name'],
            'building_name' => $data['building_name'] ?? null,
            'floor_number' => $data['floor_number'] ?? null,
            'apartment_number' => $data['apartment_number'] ?? null,
            'notes' => $data['notes'] ?? null,
            'address_type' => $data['type'] ?? 'home',
            'is_default' => (bool) ($data['is_default'] ?? false),
        ];
    }

    private function customer(): Customer
    {
        return Auth::guard('customer')->user();
    }

    private function locale(Request $request): string
    {
        $locale = in_array($request->input('locale'), ['en', 'ar'], true) ? $request->input('locale') : 'en';
        app()->setLocale($locale);

        return $locale;
    }
}
