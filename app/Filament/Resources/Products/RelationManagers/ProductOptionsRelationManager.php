<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductOptionsRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'productOptions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('option_id')
                    ->relationship('option', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('price')
                    ->numeric()
                    ->prefix('$')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('option.name')
            ->columns([
                TextColumn::make('option.name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('price')
                    ->money()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
