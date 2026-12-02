<?php

namespace App\Filament\Resources\Sliders\Pages;

use App\Filament\Base\Pages\BaseCreateRecord;
use App\Filament\Resources\Sliders\SliderResource;

class CreateSlider extends BaseCreateRecord
{
    protected static string $resource = SliderResource::class;

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        if (! true) {
        }

        return $data;
    }
}
