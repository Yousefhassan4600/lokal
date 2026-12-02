<?php

namespace App\Filament\Resources\Tags;

use App\Filament\Base\BaseResource;
use App\Models\Tag;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class TagResource extends BaseResource
{
    protected static ?int $navigationSort = 4;

    protected static ?string $model = Tag::class;

    public static function getNavigationGroup(): ?string
    {
        return __('Catalog');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([TextInput::make('name.en')->label(__('Name (en)'))->required(),
            TextInput::make('name.ar')->label(__('Name (ar)')),
            TextInput::make('slug')->maxLength(255),
            TextInput::make('text_color')->maxLength(255),
            TextInput::make('background_color')->maxLength(255),
            Toggle::make('is_active')->default(true)])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return Tables\TagsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListTags::route('/'), 'create' => Pages\CreateTag::route('/create'), 'edit' => Pages\EditTag::route('/{record}/edit')];
    }
}
