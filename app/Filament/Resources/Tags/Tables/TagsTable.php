<?php

namespace App\Filament\Resources\Tags\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class TagsTable extends BaseTable
{
    protected function columns(): array
    {
        return [TextColumn::make('id')->sortable(), TextColumn::make('name')->searchable()->sortable(), TextColumn::make('slug')->searchable()->sortable(), IconColumn::make('is_active')->boolean(), TextColumn::make('created_at')->dateTime()->sortable()];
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
