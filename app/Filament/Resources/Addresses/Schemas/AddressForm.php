<?php

namespace App\Filament\Resources\Addresses\Schemas;

use App\Enums\AddressTypes;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Models\Area;
use App\Models\City;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AddressForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->label(__('Customer'))
                    ->relationship('customer', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->first_name} {$record->last_name} - {$record->phone}")
                    ->searchable(['first_name', 'last_name', 'phone'])
                    ->preload()
                    ->required()
                    ->hidden(fn ($livewire) => $livewire instanceof AddressesRelationManager),

                Select::make('country_id')
                    ->relationship('country', 'name')
                    ->label(__('Country'))
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($set) {
                        $set('city_id', null);
                        $set('area_id', null);
                    })
                    ->required(),

                Select::make('city_id')
                    ->label(__('Area'))
                    ->searchable()
                    ->preload()
                    ->live()
                    ->options(function ($get) {
                        $countryId = $get('country_id');
                        if (! $countryId) {
                            return [];
                        }

                        return City::where('country_id', $countryId)
                            ->pluck('name', 'id');
                    })
                    ->afterStateUpdated(function ($set) {
                        $set('area_id', null);
                    })
                    ->required(),

                Select::make('area_id')
                    ->label(__('City'))
                    ->searchable()

                    ->preload()
                    ->options(function ($get) {
                        $cityId = $get('city_id');
                        if (! $cityId) {
                            return [];
                        }

                        return Area::where('city_id', $cityId)
                            ->pluck('name', 'id');
                    })
                    ->required(),

                TextInput::make('street_name')
                    ->label(__('Street Name'))
                    ->maxLength(255),

                TextInput::make('building_name')
                    ->label(__('Building Name'))
                    ->maxLength(255),

                TextInput::make('apartment_number')
                    ->label(__('Apartment Number'))
                    ->maxLength(255),

                TextInput::make('floor_number')
                    ->label(__('Floor Number'))
                    ->maxLength(255),

                Textarea::make('notes')
                    ->label(__('Notes'))
                    ->rows(3),

                Textarea::make('national_address')
                    ->label(__('National Address'))
                    ->required()
                    ->rows(3),

                Select::make('address_type')
                    ->label(__('Address Type'))
                    ->options(AddressTypes::class)
                    ->required(),

                TextInput::make('lat')
                    ->label(__('Lat'))
                    ->maxLength(255),

                TextInput::make('lng')
                    ->label(__('Lng'))
                    ->maxLength(255),

                Toggle::make('is_default')
                    ->label(__('Is Default'))
                    ->default(false),

            ]);
    }
}
