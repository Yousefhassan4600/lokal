<?php

namespace App\Filament\Resources\PaymentTransactions\Tables;

use App\Filament\Base\BaseTable;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class PaymentTransactionsTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'order',
        ];
    }

    protected function getDefaultSort(): ?string
    {
        return 'created_at';
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label(__('ID'))
                ->sortable()
                ->searchable(),

            TextColumn::make('order.id')
                ->label(__('Order'))
                ->formatStateUsing(fn ($state) => '#'.$state)
                ->sortable()
                ->searchable()
                ->url(fn ($record) => $record->order ? OrderResource::getUrl('view', ['record' => $record->order]) : null),

            TextColumn::make('payment_transaction_number')
                ->label(__('Transaction Number'))
                ->searchable()
                ->copyable()
                ->copyMessage(__('Copied!'))
                ->limit(20),

            TextColumn::make('amount')
                ->label(__('Amount'))
                ->money(store_currency_label())
                ->sortable(),

            TextColumn::make('status')
                ->label(__('Status'))
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'success' => 'success',
                    'failed' => 'danger',
                    'pending' => 'warning',
                    default => 'gray',
                }),

            TextColumn::make('payment_method')
                ->label(__('Payment Method'))
                ->sortable(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime('Y-m-d H:i')
                ->sortable(),
        ];
    }

    protected function filters(): array
    {
        return [
            SelectFilter::make('status')
                ->label(__('Status'))
                ->options([
                    'pending' => __('Pending'),
                    'success' => __('Success'),
                    'failed' => __('Failed'),
                ]),
        ];
    }

    protected function recordActions(): array
    {
        return [
            ViewAction::make('view')
                ->hiddenLabel()
                ->color('info')
                ->tooltip(__('View'))
                ->size('lg')
                ->icon(Heroicon::Eye),
        ];
    }

    protected function toolbarActions(): array
    {
        return [];
    }
}
