<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Products\ProductResource;

class ListProducts extends BaseListRecords
{
    protected static string $resource = ProductResource::class;
}
