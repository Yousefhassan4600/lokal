<?php

namespace App\Support\Storefront;

use App\Models\Address;
use App\Models\City;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductOptionCombination;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/** Small shared view models for the light storefront pages (checkout, account, orders). */
class StoreData
{
    public static function store(): array
    {
        $settings = Setting::query()->where('scope', 'global')->first()?->data ?? [];

        return [
            'name' => $settings['name'] ?? config('app.name', 'Lokal'),
            'logo' => ! empty($settings['transparent_logo']) ? Storage::disk('public')->url($settings['transparent_logo']) : null,
        ];
    }

    /** Active cities with their active areas, for address forms. */
    public static function cities(): array
    {
        return City::where('is_active', true)
            ->with(['areas' => fn ($query) => $query->where('is_active', true)->orderBy('id')])
            ->orderBy('id')->get()
            ->map(fn ($city) => [
                'id' => $city->id,
                'name' => $city->name,
                'areas' => $city->areas->map(fn ($area) => ['id' => $area->id, 'name' => $area->name])->values(),
            ])->values()->all();
    }

    public static function address(Address $address): array
    {
        $parts = array_filter([
            $address->street_name,
            $address->building_name ? __('Building').' '.$address->building_name : null,
            $address->floor_number ? __('Floor').' '.$address->floor_number : null,
            $address->apartment_number ? __('Apt').' '.$address->apartment_number : null,
        ]);

        return [
            'id' => $address->id,
            'type' => $address->address_type?->value ?? 'home',
            'city_id' => $address->city_id,
            'area_id' => $address->area_id,
            'city' => $address->city?->name,
            'area' => $address->area?->name,
            'street_name' => $address->street_name,
            'building_name' => $address->building_name,
            'floor_number' => $address->floor_number,
            'apartment_number' => $address->apartment_number,
            'notes' => $address->notes,
            'is_default' => (bool) $address->is_default,
            'line' => implode(', ', $parts),
            'place' => implode(' · ', array_filter([$address->area?->name, $address->city?->name])),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function addresses(Customer $customer): array
    {
        return $customer->addresses()->with(['city', 'area'])->orderByDesc('is_default')->latest('id')->get()
            ->map(fn (Address $address) => self::address($address))->all();
    }

    /** Name, photo, colour and size of a sellable combination. */
    public static function item(?ProductOptionCombination $variant, ?Product $product = null): array
    {
        $product ??= $variant?->product;
        $options = $variant?->combinations->map(fn ($link) => $link->productOption?->option)->filter() ?? collect();
        $color = $options->first(fn ($option) => $option->type === 'color');
        $size = $options->first(fn ($option) => $option->type !== 'color');
        $image = $variant?->image ?: $product?->image;

        return [
            'name' => $product?->name ?? __('Unavailable item'),
            'image' => $image ? Storage::disk('public')->url($image) : null,
            'color' => $color ? ['name' => $color->name, 'hex' => $color->value] : null,
            'size' => $size?->name,
        ];
    }

    public static function customer(?Customer $customer): ?array
    {
        return $customer ? [
            'id' => $customer->id,
            'name' => $customer->full_name,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'complete' => (bool) $customer->profile_completed,
        ] : null;
    }
}
