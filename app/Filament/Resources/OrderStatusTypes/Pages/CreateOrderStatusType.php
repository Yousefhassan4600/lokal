<?php

namespace App\Filament\Resources\OrderStatusTypes\Pages;

use App\Filament\Base\Pages\BaseCreateRecord;
use App\Filament\Resources\OrderStatusTypes\OrderStatusTypeResource;

class CreateOrderStatusType extends BaseCreateRecord
{
    protected static string $resource = OrderStatusTypeResource::class;
}
