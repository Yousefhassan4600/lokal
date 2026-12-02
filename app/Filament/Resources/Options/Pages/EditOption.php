<?php

namespace App\Filament\Resources\Options\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Options\OptionResource;

class EditOption extends BaseEditRecord
{
    protected static string $resource = OptionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

    }
}
