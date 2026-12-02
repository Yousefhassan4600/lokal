<?php

namespace App\Filament\Resources\Areas\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AreaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('city_id')
                    ->label(__('Area'))
                    ->relationship('city', 'name')
                    ->required()
                    ->preload()
                    ->searchable(),
                TextInput::make('name.ar')
                    ->label(__('Name (ar)'))
                    ->required(),
                TextInput::make('name.en')
                    ->label(__('Name (en)'))
                    ->required(),
                TextInput::make('code')
                    ->label(__('Code'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('postal_code')
                    ->label(__('Postal Code'))
                    ->maxLength(255),
                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->required()
                    ->default(true),
            ]);
    }
}
