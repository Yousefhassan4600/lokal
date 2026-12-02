<?php

namespace App\Filament\Resources\Addresses\Tables;

use App\Filament\Base\BaseTable;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class AddressesTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'customer',
            'country',
            'city',
            'area',
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label(__('#'))
                ->searchable(),

            TextColumn::make('customer.fullNameWithPhone')
                ->label(__('Customer'))
                ->searchable(['first_name', 'last_name', 'phone'])
                ->color('info')
                ->toggleable()
                ->hidden(fn ($livewire) => $livewire instanceof AddressesRelationManager)
                ->url(fn ($record) => $record->customer ? CustomerResource::getUrl('edit', [
                    'record' => $record->customer,
                ]) : null),

            TextColumn::make('national_address')
                ->label(__('National Address'))
                ->searchable()
                ->sortable(),

            TextColumn::make('address_type')
                ->label(__('Address Type'))
                ->badge()
                ->sortable(),

            TextColumn::make('country.name')
                ->label(__('Country'))
                ->searchable()
                ->sortable(),

            TextColumn::make('city.name')
                ->label(__('Area'))
                ->searchable()
                ->sortable(),

            TextColumn::make('area.name')
                ->label(__('City'))
                ->searchable()
                ->sortable(),

            IconColumn::make('is_default')
                ->label(__('Is Default'))
                ->boolean()
                ->sortable(),
        ];
    }
}
