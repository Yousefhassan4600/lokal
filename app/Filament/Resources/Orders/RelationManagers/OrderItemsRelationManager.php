<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderItemsRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'orderItems';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('product.name'), TextColumn::make('quantity'), TextColumn::make('final_price'), TextColumn::make('total')]);
    }
}
