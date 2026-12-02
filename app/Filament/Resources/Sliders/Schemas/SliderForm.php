<?php

namespace App\Filament\Resources\Sliders\Schemas;

use App\Models\Slider;
use App\Support\Storage\MediaPath;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class SliderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                FileUpload::make('image')
                    ->label(__('Image'))
                    ->image()
                    ->visibility('public')->disk('public')->directory(fn (Get $get, ?Slider $record): string => MediaPath::forRecord('sliders', $record))
                    ->required()
                    ->columnSpanFull(),
                FileUpload::make('phone_image')
                    ->label(__('Phone Image'))
                    ->image()
                    ->visibility('public')->disk('public')->directory(fn (Get $get, ?Slider $record): string => MediaPath::forRecord('sliders', $record))
                    ->columnSpanFull(),
                TextInput::make('url')
                    ->label(__('Url'))
                    ->url()
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->required()
                    ->default(true),
            ]);
    }
}
