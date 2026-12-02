<?php

namespace App\Filament\Resources\Cities\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Cities\CityResource;
use Filament\Actions;

class EditCity extends BaseEditRecord
{
    protected static string $resource = CityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}
