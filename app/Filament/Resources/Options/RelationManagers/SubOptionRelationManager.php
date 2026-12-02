<?php

namespace App\Filament\Resources\Options\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use App\Filament\Resources\Options\Schemas\OptionForm;
use App\Filament\Resources\Options\Tables\OptionsTable;
use Filament\Actions\CreateAction;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SubOptionRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'children';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Sub Options');
    }

    public static function getModelLabel(): string
    {
        return __('Sub Option');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Sub Options');
    }

    public function form(Schema $schema): Schema
    {
        return OptionForm::configure($schema, 'relation_manager', $this->ownerRecord->type);
    }

    public function table(Table $table): Table
    {
        return OptionsTable::configure($table, 'relation_manager', $this->ownerRecord->type);
    }

    public function getTableHeaderActions(): array
    {

        return [
            CreateAction::make()
                ->label(__('Create Sub Option'))
                ->mutateFormDataUsing(function (array $data): array {
                    $data['parent_id'] = $this->ownerRecord->getKey();
                    $data['type'] = $this->ownerRecord->type;

                    return $data;
                }),
        ];
    }
}
