<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCustomers extends BaseListRecords
{
    protected static string $resource = CustomerResource::class;

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make(__('All'))
                ->badge(Customer::count()),
            'active' => Tab::make(__('Active'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge(Customer::where('is_active', true)->count()),

            'inactive' => Tab::make(__('Inactive'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(Customer::where('is_active', false)->count()),
        ];

        return $tabs;
    }
}
