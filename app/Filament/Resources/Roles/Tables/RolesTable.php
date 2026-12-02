<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\TextColumn;

class RolesTable extends BaseTable
{
    protected function columns(): array
    {
        return [TextColumn::make('name')->searchable()->sortable(), TextColumn::make('guard_name')->label(__('Guard'))->badge(), TextColumn::make('permissions_count')->label(__('Permissions'))->counts('permissions')->badge(), TextColumn::make('users_count')->label(__('Users'))->counts('users'), TextColumn::make('updated_at')->dateTime()];
    }

    protected function filters(): array
    {
        return [];
    }

    protected function hasViewAction(): bool
    {
        return false;
    }

    protected function hasRestoreAction(): bool
    {
        return false;
    }
}
