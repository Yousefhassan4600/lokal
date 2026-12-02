<?php

namespace App\Filament\Resources\OrderStatusTypes\Schemas;

use App\Enums\OrderStatusTypes;
use App\Enums\OrderTypes;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class OrderStatusTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name.ar')
                    ->label(__('Name (ar)'))
                    ->required(),

                TextInput::make('name.en')
                    ->label(__('Name (en)'))
                    ->required(),

                Select::make('slug')
                    ->label(__('Special Value'))
                    ->options([
                        OrderStatusTypes::pending->value => __('pending'),
                        OrderStatusTypes::reviewed->value => __('reviewed'),
                        OrderStatusTypes::preparing->value => __('preparing'),
                        OrderStatusTypes::prepared->value => __('prepared'),
                        OrderStatusTypes::out_for_delivery->value => __('out_for_delivery'),
                        OrderStatusTypes::delivered->value => __('delivered'),
                        OrderStatusTypes::cancelled->value => __('cancelled'),
                        OrderStatusTypes::rejected->value => __('rejected'),
                        OrderStatusTypes::returning->value => __('returning'),
                        OrderStatusTypes::returned->value => __('returned'),
                        OrderStatusTypes::denied->value => __('denied'),
                        OrderStatusTypes::return_accepted->value => __('return_accepted'),
                        OrderStatusTypes::return_rejected->value => __('return_rejected'),
                        OrderStatusTypes::return_request_received->value => __('return_request_received'),
                    ])
                    ->required(),

                Select::make('range')
                    ->label(__('Range'))
                    ->options([
                        OrderTypes::orders->value => __('Orders'),
                        OrderTypes::returned->value => __('Returned'),
                    ])
                    ->required(),

                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->default(true),
            ]);
    }
}
