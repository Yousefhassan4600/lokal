<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255), TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            TextInput::make('password')->password()->revealable()->minLength(12)->required(fn (string $operation): bool => $operation === 'create')->dehydrated(fn ($state) => filled($state)),
            Select::make('roles')->label(__('Roles'))->relationship('roles', 'name', modifyQueryUsing: fn (Builder $query) => $query->where('guard_name', 'web'))->multiple()->preload()->searchable()->visible(fn (): bool => auth()->user()?->hasRole('admin') ?? false),
            TextInput::make('phone')->tel(), Toggle::make('is_active')->default(true), Hidden::make('type')->default('admin'),
        ]);
    }
}
