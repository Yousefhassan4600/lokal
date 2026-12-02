<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [Stat::make(__('Orders'), Order::count()), Stat::make(__('Revenue'), number_format((float) Order::where('is_paid', true)->sum('total'), 2).' '.store_currency_label()), Stat::make(__('Products'), Product::count()), Stat::make(__('Customers'), Customer::count())];
    }
}
