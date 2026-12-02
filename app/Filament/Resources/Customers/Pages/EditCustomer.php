<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Customers\CustomerResource;

class EditCustomer extends BaseEditRecord
{
    protected static string $resource = CustomerResource::class;
}
