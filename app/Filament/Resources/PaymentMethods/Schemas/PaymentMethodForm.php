<?php

namespace App\Filament\Resources\PaymentMethods\Schemas;

use App\Enums\PaymentGates;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentMethodForm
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
                    ->label(__('Payment Gate'))
                    ->options([
                        PaymentGates::cod->value => __('COD'),
                        PaymentGates::wallet->value => __('Wallet'),
                        PaymentGates::instapay->value => __('Instapay'),
                        PaymentGates::mobileWallet->value => __('Mobile Wallet'),
                        PaymentGates::bankTransfer->value => __('Bank Transfer'),
                    ])
                    ->required(),

                FileUpload::make('image')
                    ->label(__('Image'))
                    ->image()
                    ->visibility('public')->disk('public')->directory('payment-methods'),

                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->default(true),

                Toggle::make('require_confirmation')
                    ->label(__('Require Confirmation'))
                    ->default(false),
            ])->columns(1);
    }
}
