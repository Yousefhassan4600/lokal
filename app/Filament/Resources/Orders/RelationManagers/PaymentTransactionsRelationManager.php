<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentTransactionsRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'paymentTransactions';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('payment_transaction_number'), TextColumn::make('amount'), TextColumn::make('status'), TextColumn::make('created_at')->dateTime()]);
    }
}
