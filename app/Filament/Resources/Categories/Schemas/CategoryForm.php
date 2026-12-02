<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use App\Support\Storage\MediaPath;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema, bool $hasMarketingFields = true): Schema
    {
        return $schema
            ->components([

                TextInput::make('name.ar')
                    ->label(__('Name (ar)'))
                    ->required(),

                TextInput::make('name.en')
                    ->label(__('Name (en)'))
                    ->afterStateUpdated(fn (callable $set, $state, $operation) => $set('slug', Str::slug($state)))
                    ->required(),

                Hidden::make('slug')
                    ->label(__('Slug'))
                    ->dehydrated(true)
                    ->required(),

                FileUpload::make('image')
                    ->label(__('Image'))
                    ->image()
                    ->disk('public')
                    ->columnSpanFull()
                    ->visibility('public')->disk('public')->directory(fn (Get $get, ?Category $record): string => MediaPath::forRecord('categories', $record)),

                ...($hasMarketingFields ? [
                    FileUpload::make('banner')
                        ->label(__('Banner'))
                        ->image()
                        ->disk('public')
                        ->columnSpanFull()
                        ->visibility('public')->disk('public')->directory(fn (Get $get, ?Category $record): string => MediaPath::forRecord('category-banners', $record)),
                ] : []),

                Grid::make($hasMarketingFields ? 3 : 1)->schema([
                    Toggle::make('is_active')
                        ->label(__('Is Active'))
                        ->default(true),

                    ...($hasMarketingFields ? [
                        Toggle::make('is_best')
                            ->label(__('Is Best'))
                            ->default(false),

                        Toggle::make('is_home_screen')
                            ->label(__('Is Home Screen'))
                            ->default(false),
                    ] : []),
                ])->columnSpan(2),
            ]);
    }
}
