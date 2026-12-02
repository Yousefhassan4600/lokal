<?php

namespace App\Filament\Resources\Additions;

use App\Filament\Base\BaseResource;
use App\Filament\Resources\Additions\Pages\ListAdditions;
use App\Filament\Resources\Additions\Schemas\AdditionForm;
use App\Filament\Resources\Additions\Tables\AdditionsTable;
use App\Models\Addition;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class AdditionResource extends BaseResource
{
    protected static ?string $model = Addition::class;

    protected static bool $isScopedToTenant = false;

    public static function getNavigationGroup(): ?string
    {
        return __('Catalog');
    }

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('Additions');
    }

    public static function getModelLabel(): string
    {
        return __('Addition');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Additions');
    }

    public static function form(Schema $schema): Schema
    {
        return AdditionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdditionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdditions::route('/'),
        ];
    }
}
