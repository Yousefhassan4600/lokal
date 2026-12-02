<?php

namespace App\Filament\Resources\Cities\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('country_id')
                    ->label(__('Country'))
                    ->relationship('country', 'name')
                    ->required()
                    ->preload()
                    ->searchable(),
                TextInput::make('name.ar')
                    ->label(__('Name (ar)'))
                    ->required(),
                TextInput::make('name.en')
                    ->label(__('Name (en)'))
                    ->required(),
                // TextInput::make('code')
                //     ->label(__('Code'))
                //     ->required()
                //     ->maxLength(255),
                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->required()
                    ->default(true),
            ]);
    }
}
