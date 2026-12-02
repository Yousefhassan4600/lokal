<?php

namespace App\Filament\Resources\Sliders\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Sliders\SliderResource;

class EditSlider extends BaseEditRecord
{
    protected static string $resource = SliderResource::class;

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        if (! true) {
        }

        return $data;
    }
}
