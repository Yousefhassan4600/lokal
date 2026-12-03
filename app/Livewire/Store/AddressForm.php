<?php

namespace App\Livewire\Store;

use App\Enums\AddressTypes;
use App\Livewire\Store\Concerns\StorePage;
use App\Models\City;
use App\Models\Country;
use App\Support\Storefront\StoreData;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Add or edit one saved address (account page and checkout). Tells its parent with `address-saved`. */
class AddressForm extends Component
{
    use StorePage;

    #[Locked]
    public ?int $addressId = null;
    public bool $compact = false;
    public bool $cancellable = true;

    public string $type = 'home';
    /** Untyped: the selects send "" until something is chosen. */
    public $city_id = null;
    public $area_id = null;
    public string $street_name = '';
    public string $building_name = '';
    public string $floor_number = '';
    public string $apartment_number = '';
    public string $notes = '';
    public bool $is_default = false;

    public function mount(string $locale, ?int $addressId = null): void
    {
        $this->locale = $locale;
        app()->setLocale($locale);
        if ($addressId && ($address = auth('customer')->user()?->addresses()->find($addressId))) {
            $this->addressId = $address->id;
            $this->fill([
                'type' => $address->address_type?->value ?? 'home', 'city_id' => $address->city_id, 'area_id' => $address->area_id,
                'street_name' => (string) $address->street_name, 'building_name' => (string) $address->building_name,
                'floor_number' => (string) $address->floor_number, 'apartment_number' => (string) $address->apartment_number,
                'notes' => (string) $address->notes, 'is_default' => (bool) $address->is_default,
            ]);
        }
    }

    public function updatedCityId(): void
    {
        $this->area_id = null;
    }

    public function save(): void
    {
        $customer = $this->shopper();
        if (! $customer) {
            return;
        }
        $data = $this->validate([
            'type' => ['required', Rule::in(AddressTypes::values())],
            'city_id' => ['required', 'integer'],
            'area_id' => ['required', 'integer'],
            'street_name' => ['required', 'string', 'max:190'],
            'building_name' => ['nullable', 'string', 'max:60'],
            'floor_number' => ['nullable', 'string', 'max:20'],
            'apartment_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:300'],
            'is_default' => ['boolean'],
        ], [], [
            'city_id' => tr('city', 'المدينة'), 'area_id' => tr('area', 'المنطقة'), 'street_name' => tr('street', 'الشارع'),
        ]);
        $city = City::where('is_active', true)->find($data['city_id']);
        if (! $city) {
            $this->addError('city_id', __('Choose a city.'));

            return;
        }
        if (! $city->areas()->where('is_active', true)->whereKey($data['area_id'])->exists()) {
            $this->addError('area_id', __('Choose an area in this city.'));

            return;
        }
        $values = [
            'country_id' => $city->country_id ?? Country::where('is_active', true)->orderBy('sort')->value('id'),
            'city_id' => $city->id, 'area_id' => $data['area_id'], 'street_name' => $data['street_name'],
            'building_name' => $data['building_name'] ?: null, 'floor_number' => $data['floor_number'] ?: null,
            'apartment_number' => $data['apartment_number'] ?: null, 'notes' => $data['notes'] ?: null,
            'address_type' => $data['type'],
        ];

        $id = DB::transaction(function () use ($customer, $values) {
            $existing = $this->addressId ? $customer->addresses()->find($this->addressId) : null;
            $default = $this->is_default || ! $customer->addresses()->whereKeyNot($existing?->id ?? 0)->exists();
            if ($default) {
                $customer->addresses()->whereKeyNot($existing?->id ?? 0)->update(['is_default' => false]);
            }
            if ($existing) {
                $existing->update([...$values, 'is_default' => $default || $existing->is_default]);

                return $existing->id;
            }

            return $customer->addresses()->create([...$values, 'is_default' => $default])->id;
        });

        $this->toast($this->addressId ? __('Address updated.') : __('Address saved.'));
        if (! $this->addressId) {
            $this->reset(['type', 'city_id', 'area_id', 'street_name', 'building_name', 'floor_number', 'apartment_number', 'notes', 'is_default']);
        }
        $this->dispatch('address-saved', id: $id);
    }

    public function cancel(): void
    {
        $this->dispatch('address-cancel');
    }

    public function render()
    {
        $cities = StoreData::cities();

        return view('livewire.store.address-form', [
            'cities' => $cities,
            'areas' => collect($cities)->firstWhere('id', $this->city_id)['areas'] ?? [],
        ]);
    }
}
