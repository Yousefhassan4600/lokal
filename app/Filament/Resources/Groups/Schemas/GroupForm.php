<?php

namespace App\Filament\Resources\Groups\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class GroupForm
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

                Hidden::make('type')
                    ->label(__('Type'))
                    ->dehydrated(true)
                    ->default('Products')
                    ->required(),

                Select::make('products')
                    ->label(__('Products'))
                    ->relationship('products', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->columnSpanFull(),

                Grid::make(2)->schema([
                    Toggle::make('is_active')
                        ->label(__('Is Active'))
                        ->default(true),
                    Toggle::make('is_home_screen')
                        ->label(__('Is Home Screen'))
                        ->default(false),
                ])->columnSpan(2),
            ]);
    }
}
