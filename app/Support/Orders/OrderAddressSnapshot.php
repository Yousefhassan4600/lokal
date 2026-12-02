<?php

namespace App\Support\Orders;

use App\Models\Address;
use App\Models\Area;
use App\Models\City;
use App\Models\Country;
use App\Models\Customer;

class OrderAddressSnapshot
{
    /** @return array<string, mixed> */
    public static function fromAddress(Address $address): array
    {
        $address->loadMissing([
            'country',
            'city',
            'area',
        ]);

        return [
            'id' => $address->getKey(),
            'customer_id' => $address->customer_id,
            'country_id' => $address->country_id,
            'city_id' => $address->city_id,
            'area_id' => $address->area_id,
            'street_name' => $address->street_name,
            'building_name' => $address->building_name,
            'apartment_number' => $address->apartment_number,
            'floor_number' => $address->floor_number,
            'notes' => $address->notes,
            'is_default' => $address->is_default,
            'address_type' => $address->address_type?->value ?? $address->address_type,
            'national_address' => $address->national_address,
            'lat' => $address->lat,
            'lng' => $address->lng,
            'recipient_full_name' => $address->customer?->full_name,
            'recipient_phone' => $address->customer?->phone,
            'recipient_email' => $address->customer?->email,
            'country_name' => $address->country?->getTranslations('name'),
            'country_code' => $address->country?->code,
            'country_dial' => $address->country?->dial,
            'country_num_phone_digits' => $address->country?->num_phone_digits,
            'country_flag' => $address->country?->flag,
            'country_is_active' => $address->country?->is_active,
            'city_name' => $address->city?->getTranslations('name'),
            'city_code' => $address->city?->code,
            'city_is_active' => $address->city?->is_active,
            'area_name' => $address->area?->getTranslations('name'),
            'area_code' => $address->area?->code,
            'area_postal_code' => $address->area?->postal_code,
            'area_is_active' => $address->area?->is_active,
        ];
    }

    /** @param array<string, mixed> $snapshot */
    public static function toAddress(array $snapshot): Address
    {
        $address = new Address;
        $address->forceFill(collect($snapshot)->only([
            'id', 'customer_id', 'country_id', 'city_id', 'area_id', 'street_name',
            'building_name', 'apartment_number', 'floor_number', 'notes',
            'is_default', 'address_type', 'national_address', 'lat', 'lng',
        ])->all());

        if ($snapshot['country_name'] ?? null) {
            $address->setRelation('country', (new Country)->forceFill([
                'id' => $snapshot['country_id'],
                'name' => $snapshot['country_name'],
                'code' => $snapshot['country_code'] ?? null,
                'dial' => $snapshot['country_dial'] ?? null,
                'num_phone_digits' => $snapshot['country_num_phone_digits'] ?? null,
                'flag' => $snapshot['country_flag'] ?? null,
                'is_active' => $snapshot['country_is_active'] ?? null,
            ]));
        }

        if ($snapshot['city_name'] ?? null) {
            $address->setRelation('city', (new City)->forceFill([
                'id' => $snapshot['city_id'],
                'name' => $snapshot['city_name'],
                'code' => $snapshot['city_code'] ?? null,
                'is_active' => $snapshot['city_is_active'] ?? null,
            ]));
        }

        if ($snapshot['area_name'] ?? null) {
            $address->setRelation('area', (new Area)->forceFill([
                'id' => $snapshot['area_id'],
                'name' => $snapshot['area_name'],
                'code' => $snapshot['area_code'] ?? null,
                'postal_code' => $snapshot['area_postal_code'] ?? null,
                'is_active' => $snapshot['area_is_active'] ?? null,
            ]));
        }

        if ($address->relationLoaded('city') && $address->relationLoaded('country')) {
            $address->city->setRelation('country', $address->country);
        }

        if ($address->relationLoaded('area') && $address->relationLoaded('city')) {
            $address->area->setRelation('city', $address->city);
        }

        return $address;
    }

    /** @param array<string, mixed> $snapshot */
    public static function toCustomer(array $snapshot): ?Customer
    {
        if (! isset($snapshot['customer_id'])) {
            return null;
        }

        $customer = new Customer;
        $customer->setRawAttributes([
            'id' => $snapshot['customer_id'],
            'full_name' => $snapshot['recipient_full_name'] ?? null,
            'phone' => $snapshot['recipient_phone'] ?? null,
            'email' => $snapshot['recipient_email'] ?? null,
        ]);

        return $customer;
    }
}
