<?php

namespace App\Filament\Resources\Coupons\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Support\HtmlString;

class CouponsTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            TextColumn::make('code')
                ->label(__('Code'))
                ->badge()
                ->color('success')
                ->searchable(),

            TextColumn::make('name')
                ->label(__('Name'))
                ->formatStateUsing(fn ($state) => $state)
                ->searchable(),

            TextColumn::make('description')
                ->label(__('Description'))
                ->wrap()
                ->formatStateUsing(fn ($state) => $state)
                ->searchable(),

            ImageColumn::make('image')
                ->label(__('Image')),

            TextColumn::make('type')
                ->label(__('Type'))
                ->formatStateUsing(
                    fn ($state) => $state === 'percentage' ? __('Percentage') : __('Fixed Amount')
                )
                ->badge(),

            TextColumn::make('value')
                ->label(__('Value'))
                ->numeric()
                ->suffix(fn ($record) => $record->type === 'percentage' ? ' %' : ' '.__('SR'))
                ->badge()
                ->color('danger')
                ->sortable(),

            TextColumn::make('minimum_amount')
                ->label(__('Minimum Value'))
                ->numeric()
                ->suffix(' '.store_currency_label())
                ->badge()
                ->color('info')
                ->sortable(),

            TextColumn::make('starts_at')
                ->label(__('Coupon Information'))
                ->default(' ')
                ->formatStateUsing(function ($state, $record) {
                    $lines = [];

                    if ($record->starts_at) {
                        $lines[] = __('Starts At').': '.e($record->starts_at->format('d/m/Y'));
                    }
                    if ($record->expires_at) {
                        $lines[] = __('Expires At').': '.e($record->expires_at->format('d/m/Y'));
                    }
                    if ($record->num_of_uses !== null) {
                        $lines[] = __('Number of Uses').': '.e($record->num_of_uses);
                    }
                    if ($record->num_of_uses_per_user !== null) {
                        $lines[] = __('Number of Uses Per User').': '.e($record->num_of_uses_per_user);
                    }

                    return new HtmlString(implode('<br>', $lines));
                })
                ->html(),

            ToggleColumn::make('is_active')
                ->label(__('Is Active')),

            IconColumn::make('free_shipping')
                ->label(__('Free Shipping'))
                ->boolean(),

            IconColumn::make('apply_highest_discount')
                ->label(__('Apply Highest Discount'))
                ->boolean(),

            IconColumn::make('exclude_discounted_items')
                ->label(__('Exclude Discounted Items'))
                ->boolean(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->toggleable(isToggledHiddenByDefault: true)
                ->sortable(),
        ];
    }
}
