<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class WishlistRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'wishlist';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Wishlist');
    }

    public static function getModelLabel(): string
    {
        return __('Wishlist');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Wishlists');
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')
                ->label(__('#'))
                ->searchable()
                ->sortable(),
            TextColumn::make('product.name')
                ->label(__('Product'))
                ->searchable()
                ->sortable(),
            ImageColumn::make('product.image')
                ->label(__('Main Image'))
                ->searchable()
                ->sortable(),
            TextColumn::make('product.price')
                ->label(__('Price'))
                ->searchable()
                ->sortable(),

        ]);
    }

    public function getTableActions(): array
    {
        return [];
    }

    public function getTableHeaderActions(): array
    {
        return [];
    }
}
