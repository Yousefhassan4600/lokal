<?php

namespace App\Filament\Base\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRelationManager extends RelationManager
{
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(parent::getTitle($ownerRecord, $pageClass));
    }

    public function getTableHeaderActions(): array
    {
        $actions = [];

        if ($this->hasCreateAction()) {
            $actions[] = CreateAction::make()->color('primary');
        }

        return array_merge($actions, $this->extraHeaderActions());
    }

    protected function hasCreateAction(): bool
    {
        return true;
    }

    protected function extraHeaderActions(): array
    {
        return [];
    }

    public function getTableFilters(): array
    {
        return array_merge(
            [
                TrashedFilter::make(),
            ],
            $this->extraTableFilters()
        );
    }

    protected function extraTableFilters(): array
    {
        return [];
    }

    public function getTableActions(): array
    {
        $actions = [];

        if ($this->hasViewAction()) {
            $actions[] = ViewAction::make('view')
                ->hiddenLabel()
                ->color('info')
                ->tooltip(__('View'))
                ->size('lg')
                ->icon(Heroicon::Eye);
        }

        if ($this->hasEditAction()) {
            $actions[] = EditAction::make()
                ->hiddenLabel()
                ->size('lg')
                ->color('primary')
                ->tooltip(__('Edit'))
                ->icon(Heroicon::PencilSquare)
                ->hidden(fn (Model $record): bool => method_exists($record, 'trashed') && $record->trashed());
        }

        if ($this->hasDeleteAction()) {
            $actions[] = DeleteAction::make()
                ->hiddenLabel()
                ->tooltip(__('Delete'))
                ->size('lg')
                ->icon(Heroicon::Trash)
                ->hidden(fn (Model $record): bool => method_exists($record, 'trashed') && $record->trashed());
        }

        if ($this->hasRestoreAction()) {
            $actions[] = RestoreAction::make()
                ->hiddenLabel()
                ->tooltip(__('Restore'))
                ->size('lg')
                ->color('danger')
                ->icon(Heroicon::ArrowPath)
                ->visible(fn (Model $record): bool => method_exists($record, 'trashed') && $record->trashed());
        }

        return array_merge($actions, $this->extraTableActions());
    }

    protected function hasViewAction(): bool
    {
        return true;
    }

    protected function hasEditAction(): bool
    {
        return true;
    }

    protected function hasDeleteAction(): bool
    {
        return true;
    }

    protected function hasRestoreAction(): bool
    {
        return true;
    }

    protected function extraTableActions(): array
    {
        return [];
    }
}
