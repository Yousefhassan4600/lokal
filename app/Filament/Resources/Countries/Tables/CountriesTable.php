<?php

namespace App\Filament\Resources\Countries\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;

class CountriesTable extends BaseTable
{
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
            TextColumn::make('code')
                ->label(__('Code'))
                ->searchable(),
            TextColumn::make('dial')
                ->label(__('Dial Code'))
                ->searchable(),
            TextColumn::make('num_phone_digits')
                ->label(__('Phone Digits'))
                ->sortable(),
            ImageColumn::make('flag')
                ->label(__('Flag')),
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

    protected function getDefaultSort(): ?string
    {
        return 'sort';
    }

    protected function getDefaultOrder(): ?string
    {
        return 'asc';
    }
}
