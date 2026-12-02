<?php

namespace App\Filament\Base;

use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class BaseTable
{
    public static function configure(Table $table): Table
    {
        $instance = new static;
        $defaultSort = $instance->getDefaultSort();

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $instance->modifyQuery($query))
            ->defaultSort($defaultSort, $instance->getDefaultOrder())
            ->reorderable($defaultSort, filled($defaultSort) && ($defaultSort !== 'id'))
            ->columns($instance->columns())
            ->filters(array_merge(
                $instance->filters(),
                $instance->extraFilters()
            ), layout: FiltersLayout::AfterContentCollapsible)
            ->recordUrl($instance->getRecordUrl())
            ->recordActions($instance->recordActions())
            ->toolbarActions(array_merge(
                $instance->toolbarActions(),
                $instance->extraToolbarActions()
            ));
    }

    abstract protected function columns(): array;

    protected function modifyQuery(Builder $query): Builder
    {
        if ($this->eagerLoads() !== []) {
            $query->with($this->eagerLoads());
        }

        if ($this->eagerLoadCounts() !== []) {
            $query->withCount($this->eagerLoadCounts());
        }

        foreach ($this->eagerLoadSums() as $relation => $column) {
            $query->withSum($relation, $column);
        }

        return $query;
    }

    protected function eagerLoads(): array
    {
        return [];
    }

    protected function eagerLoadCounts(): array
    {
        return [];
    }

    protected function eagerLoadSums(): array
    {
        return [];
    }

    protected function getDefaultSort(): ?string
    {
        return 'id';
    }

    protected function getDefaultOrder(): ?string
    {
        return 'desc';
    }

    /**
     * Get the URL for clicking on a record row.
     * Return null to disable row clicking, or a closure to generate the URL.
     */
    protected function getRecordUrl(): ?Closure
    {
        return null;
    }

    protected function filters(): array
    {
        return [
            TrashedFilter::make(),
        ];
    }

    protected function extraFilters(): array
    {
        return [];
    }

    protected function recordActions(): array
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

        if ($this->hasRestoreAction()) {
            $actions[] = RestoreAction::make()
                ->hiddenLabel()
                ->tooltip(__('Restore'))
                ->size('lg')
                ->color('danger')
                ->icon(Heroicon::ArrowPath)
                ->visible(fn (Model $record): bool => method_exists($record, 'trashed') && $record->trashed());
        }

        return array_merge($actions, $this->extraRecordActions());
    }

    protected function hasViewAction(): bool
    {
        return true;
    }

    protected function hasEditAction(): bool
    {
        return true;
    }

    protected function hasRestoreAction(): bool
    {
        return true;
    }

    protected function extraRecordActions(): array
    {
        return [];
    }

    protected function toolbarActions(): array
    {
        return [
            BulkActionGroup::make([]),
        ];
    }

    protected function extraToolbarActions(): array
    {
        return [];
    }
}
