<?php

namespace App\Filament\Resources\Tags\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Tags\TagResource;

class ListTags extends BaseListRecords
{
    protected static string $resource = TagResource::class;
}
