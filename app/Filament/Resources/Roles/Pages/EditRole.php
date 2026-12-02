<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Roles\RoleResource;

class EditRole extends BaseEditRecord
{
    protected static string $resource = RoleResource::class;

    protected function hasDeleteAction(): bool
    {
        return true;
    }
}
