<?php

namespace App\Filament\Resources\Areas\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Areas\AreaResource;
use Filament\Actions;

class EditArea extends BaseEditRecord
{
    protected static string $resource = AreaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
