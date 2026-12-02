<?php

namespace App\Filament\Resources\StockTransactions\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Str;

class StockTransactionsTable extends BaseTable
{
    protected function columns(): array
    {
        return [TextColumn::make('product.name'), TextColumn::make('quantity_delta'), TextColumn::make('quantity_after'), TextColumn::make('reason')->formatStateUsing(fn ($state): string => __(Str::headline($state instanceof \BackedEnum ? $state->value : (string) $state))), TextColumn::make('created_at')->dateTime()];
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
        return false;
    }

    protected function hasRestoreAction(): bool
    {
        return false;
    }
}
