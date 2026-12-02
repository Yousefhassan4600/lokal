<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Base\BaseTable;
use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class UsersTable extends BaseTable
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
                ->searchable()
                ->sortable(),

            TextColumn::make('phone')
                ->label(__('Phone'))
                ->searchable()
                ->copyable(),

            TextColumn::make('email')
                ->label(__('Email Address'))
                ->searchable()
                ->placeholder('-'),

            ToggleColumn::make('is_active')
                ->label(__('Is active'))
                ->disabled(fn (User $record): bool => $record->is(auth()->user()) || ! auth()->user()?->can('update', $record))

                ->sortable(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected function filters(): array
    {
        return [];
    }

    protected function hasViewAction(): bool
    {
        return false;
    }

    protected function hasEditAction(): bool
    {
        return true;
    }

    protected function hasRestoreAction(): bool
    {
        return false;
    }
}
