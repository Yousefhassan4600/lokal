<?php

namespace App\Filament\Resources\OrderStatusTypes\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class OrderStatusTypesTable extends BaseTable
{
    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            TextColumn::make('name')
                ->label(__('Name'))
                ->formatStateUsing(fn ($state) => $state)
                ->searchable(),

            TextColumn::make('slug')
                ->label(__('Special Value'))
                ->badge()
                ->color('info')
                ->formatStateUsing(
                    function ($state) {
                        switch ($state) {
                            case 'pending':
                                return __('pending');
                            case 'reviewed':
                                return __('reviewed');
                            case 'preparing':
                                return __('preparing');
                            case 'prepared':
                                return __('prepared');
                            case 'out_for_delivery':
                                return __('out_for_delivery');
                            case 'delivered':
                                return __('delivered');
                            case 'cancelled':
                                return __('cancelled');
                            case 'rejected':
                                return __('rejected');
                            case 'returning':
                                return __('returning');
                            case 'returned':
                                return __('returned');
                            case 'denied':
                                return __('denied');
                            case 'return_accepted':
                                return __('return_accepted');
                            case 'return_rejected':
                                return __('return_rejected');
                            case 'return_request_received':
                                return __('return_request_received');
                            default:
                                return $state;
                        }
                    }
                ),

            TextColumn::make('range')
                ->label(__('Range'))
                ->badge()
                ->color(fn ($state) => $state === 'orders' ? 'primary' : 'info')
                ->formatStateUsing(
                    function ($state) {
                        switch ($state) {
                            case 'orders':
                                return __('Orders');
                            case 'returned':
                                return __('Returned');
                            default:
                                return $state;
                        }
                    }
                ),

            IconColumn::make('is_active')
                ->label(__('Is Active'))
                ->boolean(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected function getDefaultSort(): ?string
    {
        return 'sort';
    }

    protected function getDefaultOrder(): ?string
    {
        return 'asc';
    }
}
