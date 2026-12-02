<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Address;
use App\Models\ProductAddition;
use App\Models\ProductOptionCombination;
use App\Models\Setting;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Customer'))->schema([
                Select::make('customer_id')->relationship('customer', 'full_name')->searchable()->preload()->required()->disabledOn('edit')->live(),
                Select::make('address_id')->label(__('Delivery address'))->options(fn ($get) => Address::where('customer_id', $get('customer_id'))->get()->mapWithKeys(fn ($address) => [$address->id => $address->street_name.' / '.$address->building_name]))->searchable()->disabledOn('edit'),
                Select::make('payment_method_id')->relationship('paymentMethod', 'name')->searchable()->preload()->required()->disabledOn('edit'),
                Select::make('coupon_id')->relationship('coupon', 'code')->searchable()->preload()->disabledOn('edit'),
            ])->columns(2)->columnSpanFull(),
            Repeater::make('items')->schema([
                Select::make('product_option_combination_id')->label(__('Product / variant'))->options(fn () => ProductOptionCombination::with('product', 'combinations.productOption.option')->where('is_active', true)->get()->mapWithKeys(fn ($variant) => [$variant->id => $variant->product_name_with_options_names]))->searchable()->required(),
                TextInput::make('quantity')->integer()->minValue(1)->default(1)->required(),
                Select::make('addition_ids')->label(__('Additions'))->multiple()->options(fn () => ProductAddition::with('addition')->get()->mapWithKeys(fn ($item) => [$item->id => $item->addition?->name.' / '.number_format((float) $item->price, 2)])),
            ])->columns(3)->minItems(1)->defaultItems(1)->visibleOn('create')->columnSpanFull(),
            TextInput::make('delivery_cost')->label(__('Delivery Cost'))->numeric()->minValue(0)->default(fn () => Setting::pricingDefaults()['delivery_cost'])->readOnly()->disabledOn('edit'),
            TextInput::make('tax_rate')->label(__('Tax Rate'))->numeric()->minValue(0)->maxValue(100)->default(fn () => Setting::pricingDefaults()['tax_rate'])->readOnly()->helperText(__('Prices include tax; tax is not added to the total.'))->disabledOn('edit'),
            Toggle::make('is_store_pickup')->default(false)->disabledOn('edit'),
            Toggle::make('is_paid')->default(false)->disabledOn('edit'),
            TextInput::make('paid_from_wallet')->numeric()->minValue(0)->default(0)->disabledOn('edit'),
            Textarea::make('notes')->columnSpanFull(),
        ])->columns(2);
    }
}
