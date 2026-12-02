<?php

namespace App\Filament\Resources\Groups\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class GroupsTable extends BaseTable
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
                ->searchable(),
            ToggleColumn::make('is_active')
                ->label(__('Is Active')),
            ToggleColumn::make('is_home_screen')
                ->label(__('Is Home Screen')),
            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),

        ];
    }
}
