<?php

namespace App\Filament\Resources\ReturnedOrders\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\ReturnedOrders\ReturnedOrdersResource;

class ListReturnedOrders extends BaseListRecords
{
    protected static string $resource = ReturnedOrdersResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
