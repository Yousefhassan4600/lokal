<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Base\BaseResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Filament\Resources\Roles\Tables\RolesTable;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class RoleResource extends BaseResource
{
    protected static ?string $model = Role::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Access Management');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:Role') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:Role') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('Update:Role') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return $record->name !== 'admin' && (auth()->user()?->can('Delete:Role') ?? false);
    }

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RolesTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListRoles::route('/'), 'create' => Pages\CreateRole::route('/create'), 'edit' => Pages\EditRole::route('/{record}/edit')];
    }
}
