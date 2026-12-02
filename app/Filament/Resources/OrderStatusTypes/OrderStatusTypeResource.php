<?php

namespace App\Filament\Resources\OrderStatusTypes;

use App\Filament\Base\BaseResource;
use App\Filament\Resources\OrderStatusTypes\Pages\CreateOrderStatusType;
use App\Filament\Resources\OrderStatusTypes\Pages\EditOrderStatusType;
use App\Filament\Resources\OrderStatusTypes\Pages\ListOrderStatusTypes;
use App\Filament\Resources\OrderStatusTypes\Schemas\OrderStatusTypeForm;
use App\Filament\Resources\OrderStatusTypes\Tables\OrderStatusTypesTable;
use App\Models\OrderStatusType;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class OrderStatusTypeResource extends BaseResource
{
    protected static ?string $model = OrderStatusType::class;

    protected static bool $isScopedToTenant = false;

    public static function getNavigationGroup(): ?string
    {
        return __('Settings');
    }

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('Order Statuses');
    }

    public static function canAccess(): bool
    {
        return true ?? false;
    }

    public static function getModelLabel(): string
    {
        return __('Order Status');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Order Statuses');
    }

    public static function form(Schema $schema): Schema
    {
        return OrderStatusTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrderStatusTypesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrderStatusTypes::route('/'),
            'create' => CreateOrderStatusType::route('/create'),
            'edit' => EditOrderStatusType::route('/{record}/edit'),
        ];
    }
}
