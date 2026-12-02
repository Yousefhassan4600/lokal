<?php

namespace App\Filament\Resources\Sliders\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class SlidersTable extends BaseTable
{
    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            ImageColumn::make('image')
                ->label(__('Image')),
            ImageColumn::make('phone_image')
                ->label(__('Phone Image')),
            TextColumn::make('url')
                ->label(__('Url')),
            ToggleColumn::make('is_active')
                ->label(__('Is Active')),
            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),

        ];
    }

    protected function eagerLoads(): array
    {
        return ['store'];
    }
}
