<?php

namespace App\Filament\Resources\Options\Tables;

use App\Filament\Base\BaseTable;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class OptionsTable extends BaseTable
{
    private static string $currentContext = 'resource';

    private static ?string $parentType = null;

    /**
     * Set context for conditional column display
     * 'resource' = main resource list
     * 'relation_manager' = sub options in relation manager
     */
    public static function configure(Table $table, string $context = 'resource', ?string $parentType = null): Table
    {
        self::$currentContext = $context;
        self::$parentType = $parentType;

        $instance = new static;

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $instance->modifyQuery($query))
            ->defaultSort($instance->getDefaultSort(), 'asc')
            ->reorderable($instance->getDefaultSort())
            ->columns($instance->columns())
            ->filters(array_merge(
                $instance->filters(),
                $instance->extraFilters()
            ))
            ->recordUrl(null)
            ->recordActions($instance->recordActions())
            ->toolbarActions(array_merge(
                $instance->toolbarActions(),
                $instance->extraToolbarActions()
            ));
    }

    protected function eagerLoads(): array
    {
        return [
        ];
    }

    protected function modifyQuery(Builder $query): Builder
    {
        return parent::modifyQuery($query)
            ->with([
                'children' => function (Builder|Relation $query): void {
                    $this->visibleOptionChildrenQuery($query);
                },
            ]);
    }

    protected function columns(): array
    {
        $isResource = self::$currentContext === 'resource';

        $columns = [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            TextColumn::make('name')
                ->label(__('Name'))
                ->formatStateUsing(fn ($state) => $state)
                ->searchable(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];

        // Only show created_at in main resource
        if ($isResource) {
            $columns[] = TextColumn::make('type')
                ->label(__('Type'))
                ->formatStateUsing(
                    function ($state) {
                        switch ($state) {
                            case 'text':
                                return __('Text');
                            case 'color':
                                return __('Color');
                            default:
                                return $state;
                        }
                    }
                )
                ->badge()
                ->color('success');

            // $columns[] = TextColumn::make('slug')
            //     ->label(__('Slug'))
            //     ->badge()
            //     ->color('primary');

            $columns[] = TextColumn::make('children_names')
                ->label(__('Sub Options'))
                ->getStateUsing(function ($record) {
                    if (! $record->relationLoaded('children')) {
                        $record->load([
                            'children' => function (Builder|Relation $query): void {
                                $this->visibleOptionChildrenQuery($query);
                            },
                        ]);
                    }

                    if ($record->children->isEmpty()) {
                        return [];
                    }

                    return $record->children->map(function ($child) {
                        return $child->name ?? 'N/A';
                    })->toArray();
                })
                ->formatStateUsing(fn ($state) => $state)
                ->badge()
                ->wrap()
                ->color('info');
        } else {
            if (self::$parentType === 'text') {
                // $columns[] = TextColumn::make('value')
                //     ->label(__('Price'))
                //     ->badge()
                //     ->suffix(' ' . store_currency_label())
                //     ->color('success');
            } elseif (self::$parentType === 'color') {
                $columns[] = ColorColumn::make('value')
                    ->label(__('Color'));
            }
        }

        $columns[] = ToggleColumn::make('is_active')
            ->label(__('Is Active'));

        return $columns;
    }

    protected function visibleOptionChildrenQuery(Builder|Relation $query): void
    {
        $query->orderBy('sort')->orderBy('id');
    }

    protected function getDefaultSort(): ?string
    {
        return 'sort';
    }

    protected function getDefaultOrder(): ?string
    {
        return 'asc';
    }
}
