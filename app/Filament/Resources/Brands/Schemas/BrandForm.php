<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Models\Brand;
use App\Support\Storage\MediaPath;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BrandForm
{
    public static function configure(Schema $schema): Schema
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
                    ->visibility('public')->disk('public')->directory(fn (Get $get, ?Brand $record): string => MediaPath::forRecord('brands', $record)),

                Grid::make(2)->schema([
                    Toggle::make('is_active')
                        ->label(__('Is Active'))
                        ->default(true),
                    Toggle::make('is_best')
                        ->label(__('Is Best'))
                        ->default(false),
                ])->columnSpan(2),
            ]);
    }
}
