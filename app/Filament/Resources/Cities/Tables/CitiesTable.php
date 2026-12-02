<?php

namespace App\Filament\Resources\Cities\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;

class CitiesTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'country',
        ];
    }

    public function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),
            TextColumn::make('name')
                ->label(__('Name'))
                ->searchable(),
            // TextColumn::make('code')
            //     ->label(__('Code'))
            //     ->searchable(),
            TextColumn::make('country.name')
                ->label(__('Country'))
                ->sortable(),
            IconColumn::make('is_active')
                ->label(__('Is Active'))
                ->boolean(),
            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    public function filters(): array
    {
        return [
            TrashedFilter::make(),
        ];
    }
}
