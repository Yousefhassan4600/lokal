<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\OrderStatusType;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\ExportAction;
use pxlrbt\FilamentExcel\Columns\Column;
use pxlrbt\FilamentExcel\Exports\ExcelExport;

class ListOrders extends BaseListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exports([
                ExcelExport::make('table')
                    ->fromTable()
                    ->except([
                        'customer.full_name_with_phone',
                        'order_summary',
                        'is_paid',
                    ])
                    ->withColumns([
                        Column::make('id')->heading('#'),
                        Column::make('customer.full_name')->heading(__('Customer Name')),
                        Column::make('customer.phone')->heading(__('Customer Phone')),
                        Column::make('sub_total')->heading(__('Sub Total')),
                        Column::make('tax')->heading(__('Tax')),
                        Column::make('total')->heading(__('Total')),
                        Column::make('status.orderStatusType.name')->heading(__('Order Status')),
                        Column::make('paymentMethod.name')->heading(__('Payment Method')),
                        Column::make('ordered_from')
                            ->heading(__('Ordered From'))
                            ->formatStateUsing(fn ($state) => $state === 'web' ? __('Web') : __('Point of Sale')),
                        Column::make('created_at')->heading(__('Created At')),
                    ]),
            ]),
        ];
    }

    public function getTabs(): array
    {
        $tabs = [
            'all' => Tab::make(__('All'))
                ->badge(Order::count()),
        ];

        // Add tabs for each order status type
        $statusTypes = OrderStatusType::where('is_active', true)
            ->where('is_active', true)->where('range', 'orders')
            ->orderBy('sort')

            ->get();

        foreach ($statusTypes as $statusType) {
            $tabs[$statusType->slug] = Tab::make($statusType->name)
                ->modifyQueryUsing(function (Builder $query) use ($statusType) {
                    return $query->whereHas('status.orderStatusType', function (Builder $q) use ($statusType) {
                        $q->where('id', $statusType->id);
                    });
                })
                ->badge(Order::whereHas('status.orderStatusType', function (Builder $q) use ($statusType) {
                    $q->where('id', $statusType->id);
                })->count());
        }

        // // Add tab for Point of Sale orders
        // $tabs['pos'] = Tab::make(__('Point of Sale'))
        //     ->modifyQueryUsing(function (Builder $query) {
        //         return $query->where('ordered_from', 'pos');
        //     })
        //     ->badge(Order::where('ordered_from', 'pos')->count());

        // // Add tab for Web orders
        // $tabs['web'] = Tab::make(__('Web'))
        //     ->modifyQueryUsing(function (Builder $query) {
        //         return $query->where('ordered_from', 'web');
        //     })
        //     ->badge(Order::where('ordered_from', 'web')->count());

        return $tabs;
    }
}
