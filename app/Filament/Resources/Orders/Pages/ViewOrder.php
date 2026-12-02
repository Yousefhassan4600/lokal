<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Actions\Orders\OrderStatusManager;
use App\Actions\Orders\OrderTotalsCalculator;
use App\Actions\Stock\StockManager;
use App\Enums\OrderItemRole;
use App\Enums\OrderStatusTypes;
use App\Filament\Base\Pages\BaseViewRecord;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\OrderItem;
use App\Models\OrderItemAddition;
use App\Models\OrderStatusType;
use App\Models\Product;
use App\Models\ProductAddition;
use App\Models\ProductOptionCombination;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class ViewOrder extends BaseViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->getAddProductAction()];
    }

    protected function getAddProductAction(): Action
    {
        return Action::make('addProduct')
            ->label(__('Add Product'))
            ->icon('heroicon-o-plus')
            ->color('success')
            ->form([
                Select::make('product_id')
                    ->label(__('Product'))
                    ->options(
                        Product::where('is_active', true)
                            ->get()
                            ->pluck('name', 'id')
                    )
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set) {
                        $set('product_option_combination_id', null);
                        $set('additions', []);
                    }),

                Select::make('product_option_combination_id')
                    ->label(__('Option'))
                    ->options(function (Get $get) {
                        $productId = $get('product_id');
                        if (! $productId) {
                            return [];
                        }

                        return ProductOptionCombination::where('product_id', $productId)
                            ->where('is_active', true)
                            ->get()
                            ->mapWithKeys(fn ($combo) => [
                                $combo->id => $combo->product_name_with_options_names.' - '.$combo->price.' '.store_currency_label(),
                            ]);
                    })
                    ->searchable()
                    ->required()
                    ->visible(fn (Get $get) => $get('product_id') !== null),

                // Additions selection
                CheckboxList::make('additions')
                    ->label(__('Additions'))
                    ->options(function (Get $get) {
                        $productId = $get('product_id');
                        if (! $productId) {
                            return [];
                        }

                        return ProductAddition::where('product_id', $productId)
                            ->with('addition')
                            ->get()
                            ->mapWithKeys(fn ($pa) => [
                                $pa->id => $pa->addition->name.' - '.$pa->price.' '.store_currency_label(),
                            ]);
                    })
                    ->visible(function (Get $get) {
                        $productId = $get('product_id');
                        if (! $productId) {
                            return false;
                        }

                        return ProductAddition::where('product_id', $productId)->exists();
                    })
                    ->columns(2)
                    ->gridDirection('row'),

                TextInput::make('quantity')
                    ->label(__('Quantity'))
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->required(),

                Textarea::make('notes')
                    ->label(__('Notes'))
                    ->rows(2),
            ])
            ->action(function (array $data) {
                $this->addProductToCart($data);
            });
    }

    protected function addProductToCart(array $data): void
    {
        $order = $this->record;

        $combination = ProductOptionCombination::find($data['product_option_combination_id']);
        if (! $combination) {
            Notification::make()
                ->title(__('Product option not found'))
                ->danger()
                ->send();

            return;
        }

        $selectedAdditions = $data['additions'] ?? [];
        sort($selectedAdditions); // normalize for consistent comparison

        // Check if same combination with same additions already exists in order items
        $existingItem = null;
        $candidates = OrderItem::where('order_id', $order->id)
            ->where('product_option_combination_id', $data['product_option_combination_id'])
            ->with('orderItemAdditions')
            ->get();

        foreach ($candidates as $candidate) {
            $candidateAdditions = $candidate->orderItemAdditions
                ->pluck('product_addition_id')
                ->sort()
                ->values()
                ->toArray();

            if ($candidateAdditions === $selectedAdditions) {
                $existingItem = $candidate;
                break;
            }
        }

        if ($existingItem) {
            $existingItem = app(StockManager::class)->adjustOrderItemQuantity(
                $existingItem,
                (int) $existingItem->quantity + (int) $data['quantity'],
                auth()->user(),
            );
            $existingItem->notes = $data['notes'] ?? $existingItem->notes;
            $existingItem->save();
        } else {
            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'line_role' => OrderItemRole::sale,
                'product_id' => $combination->product_id,
                'product_option_combination_id' => $data['product_option_combination_id'],
                'quantity' => $data['quantity'],
                'notes' => $data['notes'] ?? null,
                'price' => $combination->price,
                'final_price' => $combination->price_after_discount ?? $combination->price,
                'coupon_discount' => 0,
                'tamayouz_discount' => 0,
                'total_discount' => 0,
                'is_returned' => false,
                'return_quantity' => 0,
                'is_available' => true,
            ]);

            // Save selected additions for the new order item
            if (! empty($selectedAdditions)) {
                foreach ($selectedAdditions as $productAdditionId) {
                    $productAddition = ProductAddition::find($productAdditionId);
                    if ($productAddition) {
                        OrderItemAddition::create([
                            'order_item_id' => $orderItem->id,
                            'product_addition_id' => $productAdditionId,
                            'price' => $productAddition->price ?? 0,
                        ]);
                    }
                }
            }

            app(StockManager::class)->reserveForOrder($order, auth()->user());
        }

        app(OrderTotalsCalculator::class)->handle($order);

        // Force complete record refresh from database
        $this->record = $this->resolveRecord($this->record->getKey());

        Notification::make()
            ->title(__('Product added successfully'))
            ->success()
            ->send();
    }

    public function removeOrderItem(int $itemId): void
    {
        $order = $this->record;

        $item = OrderItem::find($itemId);
        if ($item && $item->order_id === $order->id) {
            app(StockManager::class)->adjustOrderItemQuantity($item, 0, auth()->user());
            $item->orderItemAdditions()->delete();
            $item->delete();

            app(OrderTotalsCalculator::class)->handle($order);

            // Force complete record refresh from database
            $this->record = $this->resolveRecord($this->record->getKey());

            Notification::make()
                ->title(__('Item removed successfully'))
                ->success()
                ->send();
        }
    }

    public function updateItemQuantity(int $itemId, int $quantity): void
    {
        if ($quantity < 1) {
            return;
        }

        $order = $this->record;

        $item = OrderItem::find($itemId);
        if ($item && $item->order_id === $order->id) {
            app(StockManager::class)->adjustOrderItemQuantity($item, $quantity, auth()->user());
            app(OrderTotalsCalculator::class)->handle($order);

            // Force complete record refresh from database
            $this->record = $this->resolveRecord($this->record->getKey());

            Notification::make()
                ->title(__('Quantity updated'))
                ->success()
                ->send();
        }
    }

    public function updateOrderStatus(int $statusTypeId): void
    {
        $order = $this->record;
        $statusType = OrderStatusType::query()->find($statusTypeId);

        if (! $statusType) {
            return;
        }

        try {
            app(OrderStatusManager::class)->transition($order, OrderStatusTypes::from($statusType->slug));
        } catch (ValidationException $e) {
            Notification::make()->title(collect($e->errors())->flatten()->first())->danger()->send();

            return;
        }

        $this->record = $this->resolveRecord($this->record->getKey());

        Notification::make()
            ->title(__('Order status updated'))
            ->success()
            ->send();
    }

    public function updatePaymentStatus(bool $isPaid): void
    {
        $order = $this->record;
        $order->is_paid = $isPaid;
        $order->save();

        $this->record = $this->resolveRecord($this->record->getKey());

        Notification::make()
            ->title(__('Payment status updated'))
            ->success()
            ->send();
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                ViewEntry::make('order_view')
                    ->view('filament.components.view-order')
                    ->columnSpanFull(),
            ]);
    }
}
