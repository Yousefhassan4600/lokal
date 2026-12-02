<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CategoriesTable extends BaseTable
{
    private static bool $hasMarketingColumns = true;

    public static function configure(Table $table, bool $hasMarketingColumns = true): Table
    {
        self::$hasMarketingColumns = $hasMarketingColumns;

        return parent::configure($table);
    }

    protected function eagerLoads(): array
    {
        return [
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            ImageColumn::make('image')
                ->label(__('Image')),
            TextColumn::make('name')
                ->label(__('Name'))
                ->formatStateUsing(fn ($state) => $state)
                ->searchable(),
            ToggleColumn::make('is_active')
                ->label(__('Is Active')),
            ...(self::$hasMarketingColumns ? [
                ToggleColumn::make('is_best')
                    ->label(__('Is Best')),
                ToggleColumn::make('is_home_screen')
                    ->label(__('Is Home Screen')),
            ] : []),
            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected function getDefaultSort(): ?string
    {
        return 'sort';
    }

    protected function getDefaultOrder(): ?string
    {
        return 'asc';
    }
}
