<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Actions\Orders\CreateReturnOrderAction;
use App\Actions\Orders\OrderStatusManager;
use App\Enums\OrderKind;
use App\Enums\OrderStatusTypes;
use App\Filament\Base\BaseTable;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\OrderStatusType;
use App\Models\ProductOptionCombination;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use pxlrbt\FilamentExcel\Actions\ExportBulkAction;

class OrdersTable extends BaseTable
{
    protected static $orderStatusTypes = null;

    protected function eagerLoads(): array
    {
        return [
            'customer',
            'paymentMethod',
            'status',
            'shippingMethod',
        ];
    }

    /**
     * Get cached order status types to avoid N+1 queries
     */
    protected static function getOrderStatusTypes()
    {
        if (static::$orderStatusTypes === null) {
            static::$orderStatusTypes = OrderStatusType::where('is_active', true)
                ->where('is_active', true)->where('range', 'orders')
                ->orderBy('sort')
                ->get()
                ->keyBy('sort');
        }

        return static::$orderStatusTypes;
    }

    /**
     * Make table rows clickable - navigate to order view page
     */
    protected function getRecordUrl(): ?\Closure
    {
        return fn ($record) => OrderResource::getUrl('view', ['record' => $record]);
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('invoice_number')
                ->label(__('Invoice Number'))
                ->searchable()
                ->sortable(),

            TextColumn::make('customer.full_name_with_phone')
                ->label(__('Customer'))
                ->searchable()
                ->url(fn ($record) => CustomerResource::getUrl('view', ['record' => $record->customer]))
                ->color('info'),

            TextColumn::make('order_summary')
                ->label(__('Order Summary'))
                ->state(function ($record) {
                    $rows = [];

                    $rows[] = __('Sub Total')." : <span class='font-bold' style='color: #000000;'>".e($record->sub_total ?? ' ──── ').' '.__('EGP').'</span>';
                    // $rows[] = __('Tax') . " : <span class='font-bold' style='color: #2563eb;'>" . e($record->tax * 100 ?? ' ──── ') . '%</span>';

                    if ($record->delivery_cost) {
                        $rows[] = __('Delivery Cost')." : <span class='font-bold' style='color: #e47200;'>".e($record->delivery_cost).' '.__('EGP').'</span>';
                    }

                    if ($record->cod > 0) {
                        $rows[] = __('COD')." : <span class='font-bold' style='color: #e47200;'>".e($record->cod).' '.__('EGP').'</span>';
                    }

                    if ($record->coupon_discount > 0) {
                        $rows[] = __('Coupon Discount')." : <span class='font-bold' style='color: #FF0000;'>".e($record->coupon_discount).' '.__('EGP').'</span>';
                    }

                    if ($record->paid_from_wallet) {
                        $rows[] = __('Paid From Wallet')." : <span class='font-bold' style='color: #FF0000;'>".e($record->paid_from_wallet).' '.__('EGP').'</span>';
                    }

                    $rows[] = __('Total')." : <span class='font-bold' style='color: #16a34a;'>".e($record->total).' '.__('EGP').'</span>';

                    if ($record->paid_from_wallet) {
                        $rows[] = __('Remaining Due')." : <span class='font-bold' style='color: #16a34a;'>".e($record->total - $record->paid_from_wallet).' '.__('EGP').'</span>';
                    }

                    return new HtmlString(implode('<br>', $rows));
                })
                ->html(),
            SelectColumn::make('status.order_status_type_id')
                ->label(__('Order Status'))
                ->options(fn () => OrderStatusType::where('is_active', true)
                    ->where('is_active', true)->where('range', 'orders')
                    ->orderBy('sort')
                    ->get()
                    ->mapWithKeys(fn (OrderStatusType $statusType): array => [$statusType->id => $statusType->name])
                    ->all())
                ->updateStateUsing(function ($record, $state) {
                    if (! $state) {
                        return;
                    }

                    $nextStatusType = OrderStatusType::query()->find($state);
                    if (! $nextStatusType) {
                        return;
                    }

                    try {
                        app(OrderStatusManager::class)->transition($record, OrderStatusTypes::from($nextStatusType->slug));
                    } catch (ValidationException $e) {
                        Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('Status updated successfully'))
                        ->success()
                        ->send();
                })
                ->searchable()
                ->sortable(),

            TextColumn::make('paymentMethod.name')
                ->label(__('Payment Method'))
                ->searchable()
                ->sortable(),

            TextColumn::make('ordered_from')
                ->label(__('Ordered From'))
                ->formatStateUsing(fn ($state) => $state === 'web' ? __('Web') : __('Point of Sale'))
                ->searchable()
                ->sortable(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable(),

            ToggleColumn::make('is_paid')
                ->label(__('Is Paid'))
                ->onColor('success')
                ->offColor('danger'),

            // ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected function filters(): array
    {
        return [
            SelectFilter::make('ordered_from')
                ->label(__('Ordered From'))
                ->options([
                    'web' => __('Web'),
                    'pos' => __('Point of Sale'),
                ]),
            SelectFilter::make('payment_method_id')
                ->label(__('Payment Method'))
                ->relationship('paymentMethod', 'name')
                ->searchable()
                ->preload(),
            Filter::make('created_at')
                ->form([
                    DatePicker::make('created_from')->label(__('Created From')),
                    DatePicker::make('created_until')->label(__('Created Until')),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when(
                            $data['created_from'],
                            fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['created_until'],
                            fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                        );
                })
                ->indicateUsing(function (array $data): array {
                    $indicators = [];
                    if ($data['created_from'] ?? null) {
                        $indicators[] = __('Created From').' '.Carbon::parse($data['created_from'])->toFormattedDateString();
                    }
                    if ($data['created_until'] ?? null) {
                        $indicators[] = __('Created Until').' '.Carbon::parse($data['created_until'])->toFormattedDateString();
                    }

                    return $indicators;
                }),
        ];
    }

    protected function recordActions(): array
    {
        return [
            ActionGroup::make([

                Action::make('transfer_image')
                    ->label(__('Transfer Image'))
                    ->icon('heroicon-o-photo')
                    ->color('danger')
                    ->visible(fn ($record) => $record->transfer_image !== null)
                    ->url(fn ($record) => $record->transfer_image ? asset('storage/'.$record->transfer_image) : null)
                    ->openUrlInNewTab(),

                Action::make('return_order')
                    ->label(__('Return Order'))
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->modalWidth('2xl')
                    ->visible(fn ($record) => $record->kind === OrderKind::sale && $record->status?->orderStatusType?->slug === 'delivered')
                    ->form(function ($record) {
                        return [
                            Select::make('kind')
                                ->label(__('Type'))
                                ->options([OrderKind::return->value => __('Return'), OrderKind::replacement->value => __('Replacement')])
                                ->default(OrderKind::return->value)
                                ->live()
                                ->required(),
                            Textarea::make('return_reason')
                                ->label(__('Return Reason'))
                                ->required()
                                ->rows(3),

                            Repeater::make('return_items')
                                ->label(__('Items to Return'))
                                ->schema([
                                    Checkbox::make('is_returned')
                                        ->label(__('Return this item'))
                                        ->live()
                                        ->default(false),

                                    Hidden::make('order_item_id'),

                                    TextEntry::make('product_name')
                                        ->label(__('Product')),

                                    TextInput::make('return_quantity')
                                        ->label(__('Return Quantity'))
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(fn ($get) => $get('max_quantity'))
                                        ->required()
                                        ->visible(fn ($get) => $get('is_returned'))
                                        ->default(fn ($get) => $get('max_quantity')),

                                    TextInput::make('return_price')
                                        ->label(__('Return Price (per item)'))
                                        ->numeric()
                                        ->required()
                                        ->visible(fn ($get) => $get('is_returned'))
                                        ->default(fn ($get) => $get('item_price')),

                                    TextEntry::make('max_quantity')
                                        ->label(__('Available Quantity'))
                                        ->visible(fn ($get) => $get('is_returned')),
                                ])
                                ->default(function ($record) {
                                    return $record->orderItems->load('orderItemAdditions')->map(function ($item) {
                                        $unitPriceWithAdditions = $item->final_price + $item->orderItemAdditions->sum('price');

                                        return [
                                            'order_item_id' => $item->id,
                                            'product_name' => $item->productOptionCombination?->product_name_with_options_names ?? 'Product',
                                            'max_quantity' => $item->quantity - $item->return_quantity,
                                            'item_price' => $unitPriceWithAdditions,
                                            'is_returned' => false,
                                            'return_quantity' => $item->quantity - $item->return_quantity,
                                            'return_price' => $unitPriceWithAdditions,
                                        ];
                                    })->toArray();
                                })
                                ->columns(2)
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false),
                            Select::make('replacement_combination_id')
                                ->label(__('Replacement Product'))
                                ->options(fn (): array => ProductOptionCombination::query()->where('is_active', true)->where('is_available', true)->with('product')->get()->mapWithKeys(fn ($combination): array => [$combination->id => $combination->product_name_with_options_names])->all())
                                ->searchable()
                                ->required(fn (Get $get): bool => $get('kind') === OrderKind::replacement->value)
                                ->visible(fn (Get $get): bool => $get('kind') === OrderKind::replacement->value),
                            TextInput::make('replacement_quantity')
                                ->label(__('Replacement Quantity'))
                                ->numeric()->minValue(1)->default(1)
                                ->required(fn (Get $get): bool => $get('kind') === OrderKind::replacement->value)
                                ->visible(fn (Get $get): bool => $get('kind') === OrderKind::replacement->value),

                        ];
                    })
                    ->action(function ($record, array $data) {
                        $items = collect($data['return_items'])->filter(fn (array $item): bool => (bool) ($item['is_returned'] ?? false))->map(fn (array $item): array => ['order_item_id' => (int) $item['order_item_id'], 'quantity' => (int) $item['return_quantity']])->values()->all();
                        $replacementItems = $data['kind'] === OrderKind::replacement->value
                            ? [['product_option_combination_id' => (int) $data['replacement_combination_id'], 'quantity' => (int) $data['replacement_quantity']]]
                            : [];

                        app(CreateReturnOrderAction::class)->handle($record, OrderKind::from($data['kind']), $items, $data['return_reason'], auth()->user(), $replacementItems, [], 'admin');

                        Notification::make()
                            ->title(__('Return request submitted successfully'))
                            ->success()
                            ->send();
                    }),

                Action::make('print_receipt')
                    ->label(__('Print Receipt'))
                    ->icon('heroicon-o-printer')
                    ->color('info')
                    ->url(fn ($record) => $record->invoiceUrl())
                    ->openUrlInNewTab(),

                // Action::make('print_preparation')
                //     ->label(__('Print Preparation'))
                //     ->icon('heroicon-o-document-text')
                //     ->color('warning')
                //     ->url(fn($record) => route('order.preparation', $record))
                //     ->openUrlInNewTab(),

                Action::make('view_address')
                    ->label(__('View Address'))
                    ->icon('heroicon-o-map-pin')
                    ->color('success')
                    ->visible(fn ($record) => $record->address_snapshot !== null || $record->address_id !== null)
                    ->modalHeading(fn ($record) => __('Order Address').' - '.__('Order').' #'.$record->id)
                    ->modalContent(function ($record) {
                        if (! $record->deliveryAddress()) {
                            return view('filament.components.no-address');
                        }

                        return view('filament.components.order-address', [
                            'address' => $record->deliveryAddress(),
                            'customer' => $record->customer,
                        ]);
                    })
                    ->modalWidth('md')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),

                Action::make('view_status_log')
                    ->label(__('Status Log'))
                    ->icon('heroicon-o-clock')
                    ->color('info')
                    ->modalHeading(fn ($record) => __('Order Status Log').' - '.__('Order').' #'.$record->id)
                    ->modalContent(function ($record) {
                        $statusLogs = $record->orderStatuses()

                            ->orderBy('created_at', 'desc')
                            ->get();

                        if ($statusLogs->isEmpty()) {
                            return view('filament.components.no-status-log');
                        }

                        return view('filament.components.order-status-log', [
                            'statusLogs' => $statusLogs,
                        ]);
                    })
                    ->modalWidth('lg')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close')),
            ]),
        ];
    }

    protected function toolbarActions(): array
    {
        return [
            BulkActionGroup::make([
                BulkAction::make('bulk_update_status')
                    ->label(__('Update Status'))
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('success')
                    ->schema([
                        Select::make('order_status_type_id')
                            ->label(__('Status'))
                            ->options(fn () => OrderStatusType::where('is_active', true)
                                ->where('is_active', true)->where('range', 'orders')
                                ->orderBy('sort') // Optional: enforce sort order
                                ->get()
                                ->mapWithKeys(fn (OrderStatusType $statusType): array => [$statusType->id => $statusType->name])
                                ->all())
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $nextStatusType = OrderStatusType::query()->find($data['order_status_type_id']);

                        if (! $nextStatusType) {
                            return;
                        }

                        $targetEnum = OrderStatusTypes::from($nextStatusType->slug);
                        $manager = app(OrderStatusManager::class);
                        $updated = 0;

                        foreach ($records as $record) {
                            try {
                                $manager->transition($record, $targetEnum);
                                $updated++;
                            } catch (ValidationException) {
                                // skip orders where transition is invalid
                            }
                        }

                        Notification::make()
                            ->title(__(':count orders updated successfully', ['count' => $updated]))
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('bulk_print_receipts')
                    ->label(__('Print Invoices'))
                    ->icon('heroicon-o-document-text')
                    ->color('warning')
                    ->modalHeading(__('Print Invoices'))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Close'))
                    ->modalWidth('2xl')
                    ->modalContent(function (Collection $records) {
                        $orderIds = $records->pluck('id')->toArray();
                        $totalCount = $records->count();

                        return view('filament.components.bulk-receipts-modal', [
                            'totalCount' => $totalCount,
                            'orderIds' => $orderIds,
                        ]);
                    })
                    ->deselectRecordsAfterCompletion(),

                BulkAction::make('change_is_paid')
                    ->label(__('Change Is Paid'))
                    ->icon('heroicon-o-currency-dollar')
                    ->color('warning')
                    ->form([
                        Select::make('is_paid')
                            ->label(__('Is Paid'))
                            ->options([
                                1 => __('Paid'),
                                0 => __('Unpaid'),
                            ])
                            ->required(),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $records->each(function ($record) use ($data) {
                            $record->update(['is_paid' => $data['is_paid']]);
                        });

                        Notification::make()
                            ->title(__('Status updated successfully'))
                            ->success()
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),

                ExportBulkAction::make()
                    ->label(__('Export'))
                    ->icon('heroicon-o-arrow-down-tray'),
            ]),
        ];
    }
}
