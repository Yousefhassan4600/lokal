<?php

namespace App\Filament\Resources\PaymentMethods\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class PaymentMethodsTable extends BaseTable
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
                ->label(__('Payment Gate'))
                ->badge()
                ->color('info')
                ->formatStateUsing(
                    function ($state) {
                        switch ($state) {
                            case 'cod':
                                return __('COD');
                            case 'wallet':
                                return __('Wallet');
                            case 'bank_transfer':
                                return __('Bank Transfer');
                            default:
                                return $state;
                        }
                    }
                ),
            ImageColumn::make('image')
                ->label(__('Image')),
            ToggleColumn::make('is_active')
                ->label(__('Is Active')),
            ToggleColumn::make('require_confirmation')
                ->label(__('Require Confirmation')),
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
