<?php

namespace App\Filament\Resources\Coupons\Schemas;

use App\Models\Coupon;
use App\Support\Storage\MediaPath;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make(__('General Information'))
                    ->schema([

                        TextInput::make('code')
                            ->label(__('Code'))
                            ->columnSpanFull()
                            ->required(),

                        TextInput::make('name.ar')
                            ->label(__('Name (ar)'))
                            ->required(),

                        TextInput::make('name.en')
                            ->label(__('Name (en)'))
                            ->required(),

                        FileUpload::make('image')
                            ->label(__('Image'))
                            ->image()
                            ->columnSpanFull()
                            ->visibility('public')->disk('public')->directory(fn (Get $get, ?Coupon $record): string => MediaPath::forRecord('coupons', $record)),

                        Textarea::make('description.ar')
                            ->label(__('Description (ar)')),

                        Textarea::make('description.en')
                            ->label(__('Description (en)')),
                    ]),

                Section::make(__('Pricing & Validity'))
                    ->schema([
                        Select::make('type')
                            ->label(__('Type'))
                            ->options([
                                'percentage' => __('Percentage'),
                                'fixed' => __('Fixed Amount'),
                            ])
                            ->default('percentage')
                            ->live()
                            ->required(),

                        TextInput::make('value')
                            ->label(__('Value'))
                            ->numeric()
                            ->live()
                            ->suffix(fn (callable $get) => $get('type') === 'percentage' ? '%' : __('SR'))
                            ->required(),

                        DatePicker::make('starts_at')
                            ->label(__('Starts At'))
                            ->required()
                            ->date(),

                        DatePicker::make('expires_at')
                            ->label(__('Expires At'))
                            ->required()
                            ->date(),

                        TextInput::make('minimum_amount')
                            ->label(__('Minimum Value'))
                            ->numeric()
                            ->suffix(store_currency_label()),

                        TextInput::make('num_of_uses')
                            ->label(__('Number of Uses'))
                            ->numeric()
                            ->minValue(0),

                        TextInput::make('num_of_uses_per_user')
                            ->label(__('Number of Uses Per User'))
                            ->numeric()
                            ->minValue(0),
                    ]),

                Grid::make(5)->schema([
                    Toggle::make('is_active')
                        ->label(__('Is Active'))
                        ->default(true),

                    Toggle::make('is_home_screen')
                        ->label(__('Is Home Screen'))
                        ->default(false),

                    Toggle::make('apply_highest_discount')
                        ->label(__('Apply Highest Discount'))
                        ->default(false),

                    Toggle::make('exclude_discounted_items')
                        ->label(__('Exclude Discounted Items'))
                        ->default(false),

                    Toggle::make('free_shipping')
                        ->label(__('Free Shipping'))
                        ->default(false),
                ])->columnSpan(2),

            ]);
    }
}
