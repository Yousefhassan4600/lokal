<?php

namespace App\Filament\Resources\CouponRedemptions;

use App\Filament\Base\BaseResource;
use App\Models\CouponRedemption;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class CouponRedemptionResource extends BaseResource
{
    protected static ?int $navigationSort = 4;

    protected static ?string $model = CouponRedemption::class;

    public static function getNavigationGroup(): ?string
    {
        return __('Carts');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Select::make('coupon_id')->relationship('coupon', 'code')->searchable()->preload()->required(),
            TextInput::make('order_id')->numeric()->required(),
            Select::make('customer_id')->relationship('customer', 'full_name')->searchable()->preload(),
            TextInput::make('discount_amount')->numeric()->default(0)])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return Tables\CouponRedemptionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListCouponRedemptions::route('/')];
    }
}
