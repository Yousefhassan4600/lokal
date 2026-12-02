<?php

namespace App\Filament\Resources\ReturnedOrders;

use App\Enums\OrderKind;
use App\Filament\Base\BaseResource;
use App\Filament\Resources\ReturnedOrders\Pages\ListReturnedOrders;
use App\Filament\Resources\ReturnedOrders\Tables\ReturnedOrdersTable;
use App\Models\Order;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReturnedOrdersResource extends BaseResource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationBadge(): ?string
    {
        return Order::whereIn('kind', [OrderKind::return, OrderKind::replacement])->count();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Orders');
    }

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('Returned Orders');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Returned Orders');
    }

    public static function getModelLabel(): string
    {
        return __('Returned Order');
    }

    public static function table(Table $table): Table
    {
        return ReturnedOrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReturnedOrders::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('kind', [OrderKind::return, OrderKind::replacement]);
    }
}
