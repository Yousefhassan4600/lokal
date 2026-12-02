<?php

namespace App\Filament\Resources\Areas\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class AreasTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'city',
        ];
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')
                ->label(__('Name'))
                ->searchable(),
            TextColumn::make('code')
                ->label(__('Code'))
                ->searchable(),
            TextColumn::make('city.name')
                ->label(__('Area'))
                ->sortable(),
            TextColumn::make('postal_code')
                ->label(__('Postal Code'))
                ->searchable(),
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
}
