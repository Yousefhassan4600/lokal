<?php

namespace App\Filament\Resources\Additions\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class AdditionsTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            TextColumn::make('name')
                ->label(__('Name'))
                ->formatStateUsing(fn ($state) => $state)
                ->searchable(),
            // TextColumn::make('description')
            //     ->label(__('Description'))
            //     ->wrap()
            //     ->formatStateUsing(fn($state) => $state)
            //     ->searchable(),
            // TextColumn::make('slug')
            //     ->label(__('Slug'))
            //     ->badge()
            //     ->color('primary'),
            TextColumn::make('price')
                ->label(__('Price'))
                ->badge()
                ->suffix(' '.store_currency_label())
                ->color('success'),
            ImageColumn::make('images')
                ->label(__('Image')),
            ToggleColumn::make('is_active')
                ->label(__('Is Active')),
            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }
}
