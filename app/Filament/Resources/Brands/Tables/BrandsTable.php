<?php

namespace App\Filament\Resources\Brands\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class BrandsTable extends BaseTable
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

            ImageColumn::make('image')
                ->label(__('Image')),
            TextColumn::make('name')
                ->label(__('Name'))
                ->formatStateUsing(fn ($state) => $state)
                ->searchable(),
            ToggleColumn::make('is_active')
                ->label(__('Is Active')),
            ToggleColumn::make('is_best')
                ->label(__('Is Best')),
            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    // protected function extraRecordActions(): array
    // {
    //     return [
    //         DeleteAction::make()
    //             ->hiddenLabel()
    //             ->color('danger')
    //             ->color('gray')
    //             ->tooltip(__('Delete'))
    //             ->hidden(fn($record) => $record->trashed()),
    //     ];
    // }
}
