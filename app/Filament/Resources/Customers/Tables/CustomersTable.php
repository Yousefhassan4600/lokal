<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Base\BaseTable;
use App\Models\Order;
use Carbon\Carbon;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class CustomersTable extends BaseTable
{
    protected function modifyQuery(Builder $query): Builder
    {
        return parent::modifyQuery(
            $query
                ->select('customers.*')
                ->addSelect([
                    'last_order_at' => Order::select('created_at')
                        ->whereColumn('customer_id', 'customers.id')
                        ->latest()
                        ->limit(1),
                ])
        );
    }

    protected function eagerLoads(): array
    {
        return [
            'defaultAddress.city',
            'defaultAddress.area',
            'defaultAddress.country',
            'wallet',
        ];
    }

    protected function eagerLoadCounts(): array
    {
        return [
            'orders',
        ];
    }

    protected function eagerLoadSums(): array
    {
        return [
            'orders' => 'total',
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            TextColumn::make('full_name')
                ->label(__('Full Name'))
                ->searchable(['first_name', 'last_name']),

            TextColumn::make('phone')
                ->label(new HtmlString(
                    __('Phone').'<br>'.
                        __('Email').'<br>'
                ))
                ->default(' ') // Force initial state to be non-empty
                ->formatStateUsing(function ($state, $record) {
                    return new HtmlString(
                        e($record->phone ?? '--').'<br>'.
                            e($record->email ?? '--').'<br>'
                    );
                })
                ->html()
                ->searchable(),

            TextColumn::make('defaultAddress')
                ->label(new HtmlString(
                    __('City').'<br>'.
                        __('Area').'<br>'.
                        __('Country').'<br>'
                ))
                ->formatStateUsing(function ($state, $record) {
                    $address = $record->defaultAddress;

                    return new HtmlString(
                        e($address?->area?->name ?? '--').'<br>'.
                            e($address?->city?->name ?? '--').'<br>'.
                            e($address?->country?->name ?? '--')
                    );
                })
                ->html(),

            TextColumn::make('orders_sum_total')
                ->label(__('Orders Summary'))
                ->sortable()
                ->default(' ')
                ->formatStateUsing(function ($record) {
                    $c = $record;
                    $orders_count = $c->orders_count ?? 0;
                    $orders_sum_total = $c->orders_sum_total ?? 0;
                    $lastOrderDate = $c->last_order_at
                        ? Carbon::parse($record->last_order_at)->format('Y-m-d')
                        : '--';

                    $html = [
                        '<div style="display: block; margin-bottom: 0.25rem;"><span style="background-color: #00ABD1; color: white; padding: 0.375rem 0.375rem; border-radius: 0.375rem; font-weight: 500; display: inline-block;">'.__('Count').': '.$orders_count.'</span></div>',
                        '<div style="display: block; margin-bottom: 0.25rem;"><span style="background-color: #00D170; color: white; padding: 0.375rem 0.375rem; border-radius: 0.375rem; font-weight: 500; display: inline-block;">'.__('Price').': '.round($orders_sum_total, 2).' '.__('EGP').'</span></div>',
                        '<div style="display: block; margin-bottom: 0.25rem;"><span style="background-color: #D1C300; color: white; padding: 0.375rem 0.375rem; border-radius: 0.375rem; font-weight: 500; display: inline-block;">'.__('Last Date').': '.$lastOrderDate.'</span></div>',
                    ];

                    return new HtmlString(implode('', $html));
                })
                ->html(),

            TextColumn::make('wallet.balance')
                ->label(__('Wallet Balance'))
                ->formatStateUsing(function ($record) {
                    $c = $record;
                    $balance = $c->wallet?->balance ?? 0;

                    $html = [
                        '<div style="display: block; margin-bottom: 0.25rem;"><span style="background-color: #00D170; color: white; padding: 0.375rem 0.375rem; border-radius: 0.375rem; font-weight: 500; display: inline-block;">'.round($balance, 2).' '.store_currency_label().'</span></div>',
                    ];

                    return new HtmlString(implode('', $html));
                })
                ->sortable(),

        ];
    }

    protected function extraFilters(): array
    {
        return [
            SelectFilter::make('group_id')
                ->relationship('group', 'name')
                ->label(__('Group')),

            SelectFilter::make('country_id')
                ->label(__('Country'))
                ->preload()
                ->searchable()
                ->multiple()
                ->relationship('defaultAddress.country', 'name')
                ->query(function ($query, $data) {
                    if (filled($data['values'])) {
                        return $query->whereHas('defaultAddress', function ($q) use ($data) {
                            $q->whereIn('country_id', $data['values']);
                        });
                    }
                }),

            SelectFilter::make('city_id')
                ->label(__('Area'))
                ->preload()
                ->searchable()
                ->multiple()
                ->relationship('defaultAddress.city', 'name')
                ->query(function ($query, $data) {
                    if (filled($data['values'])) {
                        return $query->whereHas('defaultAddress', function ($q) use ($data) {
                            $q->whereIn('city_id', $data['values']);
                        });
                    }
                }),

            SelectFilter::make('area_id')
                ->label(__('City'))
                ->preload()
                ->searchable()
                ->multiple()
                ->relationship('defaultAddress.area', 'name')
                ->query(function ($query, $data) {
                    if (filled($data['values'])) {
                        return $query->whereHas('defaultAddress', function ($q) use ($data) {
                            $q->whereIn('area_id', $data['values']);
                        });
                    }
                }),

            Filter::make('orders_sum_total')
                ->label(__('Total Order Price'))
                ->schema([
                    Section::make(__('Total Order Price'))
                        ->schema([
                            TextInput::make('from')
                                ->label(__('Lowest'))
                                ->numeric(),
                            TextInput::make('to')
                                ->label(__('Highest'))
                                ->numeric(),
                        ])->columns(2)->columnSpan(2),
                ])
                ->query(function ($query, array $data) {
                    return $query
                        ->when($data['from'], function ($q, $value) {
                            $q->whereRaw('(SELECT COALESCE(SUM(total), 0) FROM orders WHERE orders.customer_id = customers.id AND orders.deleted_at IS NULL) >= ?', [$value]);
                        })
                        ->when($data['to'], function ($q, $value) {
                            $q->whereRaw('(SELECT COALESCE(SUM(total), 0) FROM orders WHERE orders.customer_id = customers.id AND orders.deleted_at IS NULL) <= ?', [$value]);
                        });
                }),

            Filter::make('orders_count')
                ->label(__('Total Orders Count'))
                ->schema([
                    Section::make(__('Total Orders Count'))
                        ->schema([
                            TextInput::make('from')
                                ->label(__('Lowest'))
                                ->numeric(),
                            TextInput::make('to')
                                ->label(__('Highest'))
                                ->numeric(),
                        ])->columns(2),
                ])
                ->query(function ($query, array $data) {
                    return $query
                        ->when($data['from'], function ($q, $value) {
                            $q->whereRaw('(SELECT COUNT(*) FROM orders WHERE orders.customer_id = customers.id AND orders.deleted_at IS NULL) >= ?', [$value]);
                        })
                        ->when($data['to'], function ($q, $value) {
                            $q->whereRaw('(SELECT COUNT(*) FROM orders WHERE orders.customer_id = customers.id AND orders.deleted_at IS NULL) <= ?', [$value]);
                        });
                }),

        ];
    }
}
