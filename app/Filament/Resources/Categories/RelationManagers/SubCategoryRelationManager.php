<?php

namespace App\Filament\Resources\Categories\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use Filament\Actions\CreateAction;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SubCategoryRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'children';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Sub Categories');
    }

    public static function getModelLabel(): string
    {
        return __('Sub Category');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Sub Categories');
    }

    public function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema, hasMarketingFields: false);
    }

    public function table(Table $table): Table
    {
        return CategoriesTable::configure($table, hasMarketingColumns: false);
    }

    public function getTableHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('Create Sub Category'))
                ->mutateFormDataUsing(function (array $data): array {
                    $data['parent_id'] = $this->ownerRecord->getKey();

                    return $data;
                }),
        ];
    }
}
