<?php

namespace App\Filament\Resources\StockTransactions\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\StockTransactions\StockTransactionResource;

class ListStockTransactions extends BaseListRecords
{
    protected static string $resource = StockTransactionResource::class;

    protected function hasCreateAction(): bool
    {
        return false;
    }
}
