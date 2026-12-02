<?php

namespace App\Filament\Resources\Roles\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('Name'))->required()->maxLength(255)->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web'))->disabled(fn (?Role $record): bool => $record?->name === 'admin'),
            Hidden::make('guard_name')->default('web'),
            CheckboxList::make('permissions')->label(__('Permissions'))->relationship('permissions', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->where('guard_name', 'web')->orderBy('name'))
                ->getOptionLabelFromRecordUsing(function (Permission $record): string {
                    [$action,$entity] = array_pad(explode(':', $record->name, 2), 2, '');

                    return __(Str::headline($entity)).' — '.__('permission_actions.'.$action);
                })
                ->searchable()->bulkToggleable()->columns(3)->columnSpanFull()
                ->disabled(fn (?Role $record): bool => $record?->name === 'admin')
                ->helperText(fn (?Role $record): ?string => $record?->name === 'admin' ? __('The admin role always has full access.') : null),
        ])->columns(2);
    }
}
