<?php

namespace App\Filament\Resources\Additions\Schemas;

use App\Models\Addition;
use App\Support\Storage\MediaPath;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class AdditionForm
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
                    ->afterStateUpdated(fn (callable $set, $state, $operation) => $set('slug', Str::slug($state)))
                    ->required(),

                Hidden::make('slug')
                    ->label(__('Slug'))
                    ->dehydrated(true)
                    ->required(),

                FileUpload::make('images')
                    ->label(__('Image'))
                    ->image()
                    ->disk('public')
                    ->columnSpanFull()
                    ->visibility('public')->disk('public')->directory(fn (Get $get, ?Addition $record): string => MediaPath::forRecord('additions', $record)),

                TextInput::make('price')
                    ->label(__('Price'))
                    ->suffix(store_currency_label())
                    ->numeric()
                    ->default(0)
                    ->columnSpanFull(),

                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->default(true)
                    ->columnSpanFull(),
            ]);
    }
}
