<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('full_name')
                    ->label(__('Full Name'))
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('email')
                    ->label(__('Email'))
                    ->email()
                    ->unique(
                        table: Customer::class,
                        column: 'email',
                        ignoreRecord: true,

                    ),
                TextInput::make('dial_code')
                    ->label(__('Dial Code'))
                    ->required(),
                TextInput::make('phone')
                    ->label(__('Phone'))
                    ->tel()
                    ->unique(
                        table: Customer::class,
                        column: 'phone',
                        ignoreRecord: true,

                    )
                    ->required()
                    ->columnSpanFull(),

                Select::make('group_id')
                    ->label(__('Group'))
                    ->relationship('group', 'name'),
            ]);
    }
}
