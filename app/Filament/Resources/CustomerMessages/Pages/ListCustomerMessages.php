<?php

namespace App\Filament\Resources\CustomerMessages\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\CustomerMessages\CustomerMessageResource;

class ListCustomerMessages extends BaseListRecords
{
    protected static string $resource = CustomerMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
