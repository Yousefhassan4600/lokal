<?php

namespace App\Filament\Resources\Cities\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Cities\CityResource;
use Filament\Actions;

class ListCities extends BaseListRecords
{
    protected static string $resource = CityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
