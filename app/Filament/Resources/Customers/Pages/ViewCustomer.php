<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Base\Pages\BaseViewRecord;
use App\Filament\Resources\Customers\CustomerResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Colors\Color;

class ViewCustomer extends BaseViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected string $view = 'filament.pages.view-customer';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    public function depositAction(): Action
    {
        return Action::make('deposit')
            ->label(__('Deposit'))
            ->icon('heroicon-o-plus-circle')
            ->color(Color::Violet)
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
                $customer = $this->record;
                $wallet = $customer->wallet()->firstOrCreate([], ['balance' => 0]);
                $wallet->deposit($data);

                Notification::make()
                    ->title(__('Deposit successful'))
                    ->success()
                    ->send();

                $this->record->load(['wallet', 'walletTransactions']);
            });
    }

    public function withdrawAction(): Action
    {
        return Action::make('withdraw')
            ->label(__('Withdraw'))
            ->icon('heroicon-o-minus-circle')
            ->color(Color::Red)
            ->modalHeading(__('Withdraw'))
            ->modalDescription(__('Enter the amount and description to withdraw'))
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
                $customer = $this->record;
                $wallet = $customer->wallet()->firstOrCreate([], ['balance' => 0]);

                if (! $wallet->canWithdraw($data['amount'])) {
                    Notification::make()
                        ->title(__('Insufficient balance'))
                        ->danger()
                        ->send();

                    return;
                }

                $wallet->withdraw($data);

                Notification::make()
                    ->title(__('Withdrawal successful'))
                    ->success()
                    ->send();

                $this->record->load(['wallet', 'walletTransactions']);
            });
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->record->load([
            'group',
            'defaultAddress.country',
            'defaultAddress.city',
            'defaultAddress.area',
            'addresses.country',
            'addresses.city',
            'addresses.area',
            'orders.status.orderStatusType',
            'orders.paymentMethod',
            'wishlist.product',
            'wallet',
            'walletTransactions',
            'abandonedCart',
        ]);
    }
}
