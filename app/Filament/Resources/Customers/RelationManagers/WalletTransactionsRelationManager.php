<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Enums\WalletTransactionType;
use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class WalletTransactionsRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'walletTransactions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Wallet Transactions');
    }

    public static function getModelLabel(): string
    {
        return __('Transaction');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Transactions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn ($state) => $state === WalletTransactionType::DEPOSIT->value ? 'success' : 'danger')
                    ->formatStateUsing(fn ($state) => $state === WalletTransactionType::DEPOSIT->value ? __('Deposit') : __('Withdraw')),

                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->money(store_currency_label())
                    ->sortable(),

                TextColumn::make('description')
                    ->label(__('Description'))
                    ->limit(50),

                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->description(function () {
                $customer = $this->getOwnerRecord();
                $balance = $customer->wallet?->balance ?? 0;

                return __('Total Balance').': '.number_format($balance, 2).' '.store_currency_label();
            });
    }

    public function getTableActions(): array
    {
        return [];
    }

    public function getTableFilters(): array
    {
        return [];
    }

    public function getTableHeaderActions(): array
    {
        return [
            Action::make('deposit')
                ->label(__('Deposit'))
                ->icon('heroicon-o-plus-circle')
                ->color('success')
                ->modalHeading(__('Deposit'))
                ->modalDescription(__('Enter the amount and description to deposit'))
                ->schema([
                    TextInput::make('amount')
                        ->label(__('Amount'))
                        ->numeric()
                        ->required()
                        ->minValue(0.01),
                    Textarea::make('description')
                        ->label(__('Description')),
                ])
                ->action(function (array $data) {
                    $customer = $this->getOwnerRecord();
                    $wallet = $customer->wallet ?? $customer->wallet()->create(['balance' => 0]);
                    $wallet->deposit($data);
                }),

            Action::make('withdraw')
                ->label(__('Withdraw'))
                ->icon('heroicon-o-minus-circle')
                ->color('danger')
                ->schema([
                    TextInput::make('amount')
                        ->label(__('Amount'))
                        ->numeric()
                        ->required()
                        ->minValue(0.01),
                    Textarea::make('description')
                        ->label(__('Description')),
                ])
                ->action(function (array $data) {
                    $customer = $this->getOwnerRecord();
                    $wallet = $customer->wallet ?? $customer->wallet()->create(['balance' => 0]);

                    if (! $wallet->canWithdraw($data['amount'])) {
                        Notification::make()
                            ->title(__('Insufficient balance'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $wallet->withdraw($data);
                }),
        ];
    }
}
