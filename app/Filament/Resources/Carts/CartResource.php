<?php

namespace App\Filament\Resources\Carts;

use App\Filament\Base\BaseResource;
// use App\Filament\Resources\Carts\Schemas\CartForm;
use App\Filament\Resources\Carts\Pages\ListCarts;
use App\Filament\Resources\Carts\Tables\CartsTable;
use App\Models\Cart;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CartResource extends BaseResource
{
    protected static ?string $model = Cart::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationGroup(): ?string
    {
        return __('Carts');
    }

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('Left Carts');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Left Carts');
    }

    // public static function form(Schema $schema): Schema
    // {
    //     return CartForm::configure($schema);
    // }

    public static function table(Table $table): Table
    {
        return CartsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotNull('customer_id');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCarts::route('/'),
            // 'create' => CreateCart::route('/create'),
            // 'edit' => EditCart::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
