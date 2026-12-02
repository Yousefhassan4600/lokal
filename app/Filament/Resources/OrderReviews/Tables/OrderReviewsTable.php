<?php

namespace App\Filament\Resources\OrderReviews\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\TextColumn;

class OrderReviewsTable extends BaseTable
{
    protected function columns(): array
    {
        return [TextColumn::make('id')->sortable(), TextColumn::make('created_at')->dateTime()->sortable()];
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
