<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductOptionCombinationsRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'productOptionCombinations';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('image')
                    ->image()
                    ->disk('public')->visibility('public')
                    ->directory('products/variants'),

                TextInput::make('price')
                    ->numeric()
                    ->prefix('$')
                    ->required(),

                Toggle::make('is_active')
                    ->default(true),

                Toggle::make('is_available')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image'),

                TextColumn::make('price')
                    ->money()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->boolean(),

                IconColumn::make('is_available')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
