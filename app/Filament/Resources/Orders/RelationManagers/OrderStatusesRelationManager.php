<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderStatusesRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'orderStatuses';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('orderStatusType.name'), TextColumn::make('created_at')->dateTime()]);
    }
}
