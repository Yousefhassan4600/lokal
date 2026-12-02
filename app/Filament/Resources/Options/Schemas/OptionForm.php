<?php

namespace App\Filament\Resources\Options\Schemas;

use App\Enums\OptionTypes;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class OptionForm
{
    /**
     * Context for conditional field display
     * 'resource' = main resource list/create/edit
     * 'relation_manager' = sub options in relation manager
     */
    public static function configure(Schema $schema, string $context = 'resource', ?string $parentType = null): Schema
    {
        return $schema
            ->components(self::getComponents($context, $parentType));
    }

    private static function getComponents(string $context, ?string $parentType = null): array
    {
        $isResource = $context === 'resource';

        $components = [];

        if ($isResource) {
            $components[] = Select::make('type')
                ->label(__('Type'))
                ->options([
                    OptionTypes::Text->value => __('Text'),
                    OptionTypes::Color->value => __('Color'),
                ])
                ->default(OptionTypes::Text->value)
                ->required()
                ->columnSpanFull();
        } else {
            if ($parentType === OptionTypes::Text->value) {
                // $components[] = TextInput::make('value')
                //     ->label(__('Price'))
                //     ->suffix(store_currency_label())
                //     ->numeric()
                //     ->columnSpanFull();
            } else {
                $components[] = ColorPicker::make('value')
                    ->label(__('Color'))
                    ->columnSpanFull();
            }
        }

        $components[] = TextInput::make('name.ar')
            ->label(__('Name (ar)'))
            ->required();

        $components[] = TextInput::make('name.en')
            ->label(__('Name (en)'))
            ->afterStateUpdated(fn (callable $set, $state, $operation) => $set('slug', Str::slug($state)))
            ->required();

        $components[] = Hidden::make('slug')
            ->label(__('Slug'))
            ->dehydrated(true)
            ->required();

        $components[] = Toggle::make('is_active')
            ->label(__('Is Active'))
            ->columnSpanFull()
            ->default(true);

        return $components;
    }
}
