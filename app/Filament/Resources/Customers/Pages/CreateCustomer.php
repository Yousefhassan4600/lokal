<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Base\Pages\BaseCreateRecord;
use App\Filament\Resources\Customers\CustomerResource;

class CreateCustomer extends BaseCreateRecord
{
    protected static string $resource = CustomerResource::class;
}
