<?php

namespace App\Filament\Resources\ReturnedOrders\Tables;

use App\Actions\Orders\OrderStatusManager;
use App\Filament\Base\BaseTable;
use App\Models\OrderStatusType;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;

class ReturnedOrdersTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'customer',
            'parentOrder',
            'status.orderStatusType',
            'orderItems.product',
            'orderItems.productOptionCombination.product',
            'orderItems.orderItemAdditions.productAddition.addition',
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')->label('#')->sortable(),
            TextColumn::make('parent_order_id')->label(__('Original Order'))->prefix('#')->sortable(),
            TextColumn::make('kind')->label(__('Type'))->badge()->formatStateUsing(fn ($state): string => __(str($state->value ?? $state)->headline()->toString())),
            TextColumn::make('customer.full_name_with_phone')->label(__('Customer'))->searchable(),
            TextColumn::make('status.orderStatusType.name')->label(__('Status'))->badge(),
            TextColumn::make('total')->label(__('Amount Due'))->money(fn ($record): string => Setting::current()?->currency?->value ?? 'EGP'),

            TextColumn::make('created_at')->label(__('Created At'))->dateTime()->sortable(),
        ];
    }

    protected function extraRecordActions(): array
    {
        return [
            Action::make('details')
                ->label(__('Details'))
                ->icon('heroicon-o-eye')
                ->modalContent(fn ($record) => view('filament.components.return-order-details', ['order' => $record]))
                ->modalSubmitAction(false),
            Action::make('update_status')
                ->label(__('Update Status'))
                ->icon('heroicon-o-arrow-path')
                ->schema([
                    Select::make('status_id')->label(__('Status'))->required()->options(fn ($record): array => app(OrderStatusManager::class)
                        ->allowedTransitions($record)->mapWithKeys(fn (OrderStatusType $status): array => [$status->getKey() => $status->name])->all()),
                ])
                ->action(function ($record, array $data): void {
                    $status = OrderStatusType::query()->findOrFail($data['status_id']);
                    app(OrderStatusManager::class)->transition($record, $status, auth()->user());
                    Notification::make()->title(__('Order status updated'))->success()->send();
                }),

        ];
    }

    protected function hasViewAction(): bool
    {
        return false;
    }

    protected function hasEditAction(): bool
    {
        return false;
    }
}
