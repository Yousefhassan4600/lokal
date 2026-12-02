<?php

namespace App\Filament\Resources\Areas\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Areas\AreaResource;
use Filament\Actions;

class ListAreas extends BaseListRecords
{
    protected static string $resource = AreaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
