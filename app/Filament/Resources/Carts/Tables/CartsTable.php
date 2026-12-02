<?php

namespace App\Filament\Resources\Carts\Tables;

use App\Filament\Base\BaseTable;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\HtmlString;

class CartsTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'customer',
            'items.productOptionCombination',
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label('#')
                ->searchable()
                ->sortable(),

            TextColumn::make('customer.fullNameWithPhone')
                ->label(__('Customer'))
                ->searchable(['first_name', 'last_name', 'phone'])
                ->color('info')
                ->toggleable()
                ->hidden(fn ($livewire) => $livewire instanceof AddressesRelationManager)
                ->url(fn ($record) => CustomerResource::getUrl('view', ['record' => $record->customer])),

            TextColumn::make('sub_total')
                ->label(__('Sub Total'))
                ->searchable()
                ->sortable(),

            TextColumn::make('delivery_cost')->label(__('Delivery Cost'))->money('EGP'),
            TextColumn::make('tax')->label(__('Included tax'))->money('EGP'),

            TextColumn::make('total')
                ->label(__('Total'))
                ->searchable()
                ->sortable(),

            TextColumn::make('items')
                ->label(__('Products'))
                ->getStateUsing(function ($record) {
                    $html = '';
                    foreach ($record->items as $item) {
                        $productName = $item->productOptionCombination->product_name_with_options_names ?? 'Unknown Product';
                        $quantity = $item->quantity;
                        $html .= "<div class='text-sm'>";
                        $html .= "<span class='font-medium '>".__('Product').' : '.'</span>';
                        $html .= "<span class='font-medium text-danger-600' style='color: rgb(220 38 38);'> {$productName}-</span>";
                        $html .= "<span class='font-medium '>".__('Quantity').' : '.'</span>';
                        $html .= "<span class='font-bold text-success-600' style='color: rgb(22 163 74);'>{$quantity}</span>";
                        $html .= '</div>';
                    }

                    return new HtmlString($html);
                })
                ->html(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->searchable()
                ->date()
                ->sortable(),

        ];
    }

    protected function recordActions(): array
    {
        return array_merge(
            [
                DeleteAction::make()
                    ->hiddenLabel()
                    ->color('gray')
                    ->size('lg')
                    ->color('primary')
                    ->tooltip(__('Delete'))
                    ->hidden(fn ($record) => method_exists($record, 'trashed') && $record->trashed()),
                RestoreAction::make()
                    ->hiddenLabel()
                    ->tooltip(__('Restore'))
                    ->size('lg')
                    ->color('danger')
                    ->icon(Heroicon::ArrowPath)
                    ->visible(fn ($record) => method_exists($record, 'trashed') && $record->trashed()),
            ],
            $this->extraRecordActions()
        );
    }
}
