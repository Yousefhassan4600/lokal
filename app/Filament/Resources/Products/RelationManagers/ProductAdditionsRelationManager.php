<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductAdditionsRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'productAdditions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('addition_id')
                    ->relationship('addition', 'name')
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
            ->recordTitleAttribute('addition.name')
            ->columns([
                TextColumn::make('addition.name')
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
