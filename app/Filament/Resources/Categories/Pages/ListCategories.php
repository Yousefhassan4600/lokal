<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Categories\CategoryResource;

class ListCategories extends BaseListRecords
{
    protected static string $resource = CategoryResource::class;
}
