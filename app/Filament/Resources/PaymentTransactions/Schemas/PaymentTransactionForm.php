<?php

namespace App\Filament\Resources\PaymentTransactions\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Transaction Details'))
                    ->columns(2)
                    ->schema([
                        Placeholder::make('order_id')
                            ->label(__('Order'))
                            ->content(fn ($record) => $record?->order?->invoice_number ?? '-'),

                        TextInput::make('payment_transaction_number')
                            ->label(__('Transaction Number'))
                            ->disabled(),

                        TextInput::make('amount')
                            ->label(__('Amount'))
                            ->disabled()
                            ->suffix(store_currency_label()),

                        TextInput::make('status')
                            ->label(__('Status'))
                            ->disabled(),

                        TextInput::make('payment_method')
                            ->label(__('Payment Method'))
                            ->disabled(),

                        Placeholder::make('created_at')
                            ->label(__('Created At'))
                            ->content(fn ($record) => $record?->created_at?->format('Y-m-d H:i:s')),
                    ]),

                Section::make(__('Response Data'))
                    ->schema([
                        KeyValue::make('response_data')
                            ->label('')
                            ->disabled()
                            ->columnSpanFull(),
                    ])
                    ->collapsed()
                    ->collapsible(),
            ]);
    }
}
