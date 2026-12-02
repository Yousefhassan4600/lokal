<?php

namespace App\Filament\Resources\Countries\RelationManagers;

use App\Filament\Base\RelationManagers\BaseRelationManager;
use App\Models\City;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CitiesRelationManager extends BaseRelationManager
{
    protected static string $relationship = 'cities';

    protected static string $model = City::class;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Cities');
    }

    public static function getModelLabel(): string
    {
        return __('City');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Cities');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name.ar')
                    ->label(__('Name (ar)'))
                    ->required(),

                TextInput::make('name.en')
                    ->label(__('Name (en)'))

                    ->required(),

                TextInput::make('code')
                    ->label(__('Code'))
                    ->columnSpanFull()

                    ->required(),

                Toggle::make('is_active')
                    ->label(__('Is Active'))
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),

                TextColumn::make('code')
                    ->label(__('Code'))
                    ->searchable(),

                IconColumn::make('is_active')
                    ->label(__('Is Active'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
