<?php

namespace App\Filament\Resources\Countries\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CountryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name.ar')
                    ->label(__('Name (ar)'))
                    ->required(),

                TextInput::make('name.en')
                    ->label(__('Name (en)'))
                    ->required(),

                TextInput::make('code')
                    ->required()
                    ->label(__('Code')),

                TextInput::make('dial')
                    ->required()
                    ->label(__('Dial Code')),

                TextInput::make('num_phone_digits')
                    ->label(__('Phone Digits'))
                    ->helperText(__('Number of local phone digits without the leading zero.'))
                    ->numeric()
                    ->integer()
                    ->minValue(4)
                    ->maxValue(14)
                    ->required(),

                FileUpload::make('flag')
                    ->label(__('Flag'))
                    ->image()
                    ->columnSpanFull()
                    ->visibility('public')->disk('public')->directory('flags'),

                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->default(true),
            ]);
    }
}
