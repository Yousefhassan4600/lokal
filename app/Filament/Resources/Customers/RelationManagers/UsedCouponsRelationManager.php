<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UsedCouponsRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'usedCoupons';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Used Coupons');
    }

    public static function getModelLabel(): string
    {
        return __('Coupon Usage');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Coupon Usages');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')
                ->label(__('Order ID'))
                ->searchable()
                ->sortable(),
            TextColumn::make('coupon.code')
                ->label(__('Coupon Code'))
                ->searchable()
                ->sortable(),
            TextColumn::make('coupon.name')
                ->label(__('Coupon Name'))
                ->searchable(),

            TextColumn::make('created_at')
                ->label(__('Used At'))
                ->dateTime()
                ->sortable(),
        ]);
    }

    public function getTableHeaderActions(): array
    {
        return [];
    }

    public function getTableActions(): array
    {
        return [];
    }
}
