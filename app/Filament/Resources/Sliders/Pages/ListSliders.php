<?php

namespace App\Filament\Resources\Sliders\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Sliders\SliderResource;
use Filament\Actions\CreateAction;

class ListSliders extends BaseListRecords
{
    protected static string $resource = SliderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(fn (array $data): array => $this->injectStoreId($data)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function injectStoreId(array $data): array
    {
        $user = auth()->user();

        if (! true) {
        }

        return $data;
    }
}
