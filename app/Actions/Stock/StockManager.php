<?php

namespace App\Actions\Stock;

use App\Enums\OrderItemRole;
use App\Enums\StockReason;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOptionCombination;
use App\Models\Setting as Store;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockManager
{
    public function reserveForOrder(Order $order, ?User $actor = null): void
    {
        $items = $order->orderItems()

            ->whereIn('line_role', [OrderItemRole::sale->value, OrderItemRole::replacementOut->value])
            ->with([
                'product' => fn ($query) => $query,
                'productOptionCombination' => fn ($query) => $query,
            ])
            ->get();

        $holders = $this->collectHolders($items);
        $this->lockHolders($holders);

        foreach ($items as $item) {
            $this->assertOrderItemPurchasable($item);
            $holder = $this->holderFor($item);

            if ($holder === null) {
                continue;
            }

            $this->assertAvailable($holder, $item->quantity);
            $this->recordDecrement($order, $item, $holder, StockReason::order_placed, $actor);
        }
    }

    public function restoreForOrder(Order $order, StockReason $reason, ?User $actor = null): void
    {
        $items = $order->orderItems()

            ->when(
                $reason === StockReason::order_returned,
                fn ($query) => $query->where('line_role', OrderItemRole::returnIn->value),
                fn ($query) => $query->whereIn('line_role', [OrderItemRole::sale->value, OrderItemRole::replacementOut->value]),
            )
            ->with([
                'product' => fn ($query) => $query,
                'productOptionCombination' => fn ($query) => $query,
            ])
            ->get();

        $holders = $this->collectHolders($items);
        $this->lockHolders($holders);

        foreach ($items as $item) {
            $holder = $this->holderFor($item);

            if ($holder === null) {
                continue;
            }

            $this->recordIncrement($order, $item, $holder, $reason, $actor);
        }
    }

    public function adjust(
        Store $store,
        Product $product,
        ?ProductOptionCombination $combination,
        ?int $newQuantity,
        ?string $notes,
        ?User $actor,
    ): StockTransaction {
        return DB::transaction(function () use ($product, $combination, $newQuantity, $notes, $actor): StockTransaction {
            $holderClass = $combination ? ProductOptionCombination::class : Product::class;
            $holder = $holderClass::query()

                ->lockForUpdate()
                ->findOrFail(($combination ?? $product)->getKey());

            $before = $holder->quantity;
            $delta = $newQuantity !== null ? ($newQuantity - ($before ?? 0)) : 0;

            $holder->update(['quantity' => $newQuantity]);

            return StockTransaction::query()->create([
                'product_id' => $product->getKey(),
                'product_option_combination_id' => $combination?->getKey(),
                'quantity_before' => $before,
                'quantity_delta' => $delta,
                'quantity_after' => $newQuantity,
                'reason' => StockReason::manual_adjustment->value,
                'user_id' => $actor?->getKey(),
                'notes' => $notes,
            ]);
        });
    }

    public function adjustOrderItemQuantity(OrderItem $item, int $newQuantity, ?User $actor = null): OrderItem
    {
        if ($newQuantity < 0) {
            throw ValidationException::withMessages([
                'quantity' => [__('Quantity cannot be negative.')],
            ]);
        }

        return DB::transaction(function () use ($item, $newQuantity, $actor): OrderItem {
            $item = OrderItem::query()

                ->with([
                    'product' => fn ($query) => $query,
                    'productOptionCombination' => fn ($query) => $query,
                ])
                ->lockForUpdate()
                ->findOrFail($item->getKey());

            $holder = $this->holderFor($item);
            $delta = $newQuantity - (int) $item->quantity;

            if ($holder && $holder->quantity !== null && $delta !== 0) {
                $holder = $holder::query()

                    ->lockForUpdate()
                    ->findOrFail($holder->getKey());

                if ($delta > 0) {
                    $this->assertAvailable($holder, $delta);
                }

                $before = (int) $holder->quantity;
                $after = $before - $delta;
                $holder->update(['quantity' => $after]);

                StockTransaction::query()->create([
                    'product_id' => $item->product_id,
                    'product_option_combination_id' => $holder instanceof ProductOptionCombination ? $holder->getKey() : null,
                    'quantity_before' => $before,
                    'quantity_delta' => -$delta,
                    'quantity_after' => $after,
                    'reason' => StockReason::manual_adjustment->value,
                    'source_type' => (new Order)->getMorphClass(),
                    'source_id' => $item->order_id,
                    'user_id' => $actor?->getKey(),
                    'notes' => __('Order item #:item quantity changed from :from to :to.', [
                        'item' => $item->getKey(),
                        'from' => $item->quantity,
                        'to' => $newQuantity,
                    ]),
                ]);
            }

            $item->update(['quantity' => $newQuantity]);

            return $item->refresh();
        });
    }

    public function assertAvailable(Product|ProductOptionCombination $holder, int $qty): void
    {
        if ($holder->quantity === null) {
            return;
        }

        if ($holder->quantity === 0) {
            throw ValidationException::withMessages([
                'quantity' => [__('Product is out of stock.')],
            ]);
        }

        if ($holder->quantity < $qty) {
            throw ValidationException::withMessages([
                'quantity' => [__('Only :available units available.', ['available' => $holder->quantity])],
            ]);
        }
    }

    private function assertOrderItemPurchasable(OrderItem $item): void
    {
        $product = $item->product;
        $combination = $item->productOptionCombination;
        $combinationIsRequiredButInvalid = $product?->quantity_level === 'options'
            && (! $combination || ! $combination->isStorefrontVisible());

        if (
            ! $product
            || ! $product->isStorefrontVisible()
            || $product->isStorefrontUnavailable($combination)
            || $combinationIsRequiredButInvalid
        ) {
            throw ValidationException::withMessages([
                'quantity' => [__('Product is not available.')],
            ]);
        }
    }

    public function holderFor(OrderItem $item): Product|ProductOptionCombination|null
    {
        $product = $item->product;

        if (! $product) {
            return null;
        }

        if ($product->quantity_level === 'options' && $item->productOptionCombination) {
            return $item->productOptionCombination;
        }

        return $product;
    }

    private function collectHolders(Collection $items): array
    {
        $products = [];
        $combinations = [];

        foreach ($items as $item) {
            $holder = $this->holderFor($item);

            if ($holder instanceof Product) {
                $products[$holder->getKey()] = $holder;
            } elseif ($holder instanceof ProductOptionCombination) {
                $combinations[$holder->getKey()] = $holder;
            }
        }

        return ['products' => $products, 'combinations' => $combinations];
    }

    private function lockHolders(array $holders): void
    {
        $productIds = array_keys($holders['products']);
        $combinationIds = array_keys($holders['combinations']);

        if ($productIds) {
            $locked = Product::query()

                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($holders['products'] as $id => $holder) {
                if ($locked->has($id)) {
                    $holder->quantity = $locked[$id]->quantity;
                }
            }
        }

        if ($combinationIds) {
            $locked = ProductOptionCombination::query()

                ->whereIn('id', $combinationIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($holders['combinations'] as $id => $holder) {
                if ($locked->has($id)) {
                    $holder->quantity = $locked[$id]->quantity;
                }
            }
        }
    }

    private function recordDecrement(Order $order, OrderItem $item, Model $holder, StockReason $reason, ?User $actor): void
    {
        if ($holder->quantity === null) {
            return;
        }

        if ($this->alreadyRecorded($item, $reason)) {
            return;
        }

        $before = $holder->quantity;
        $after = max(0, $before - $item->quantity);

        $holder->update(['quantity' => $after]);

        StockTransaction::query()->create([
            'product_id' => $item->product_id,
            'product_option_combination_id' => $holder instanceof ProductOptionCombination ? $holder->getKey() : null,
            'quantity_before' => $before,
            'quantity_delta' => -$item->quantity,
            'quantity_after' => $after,
            'reason' => $reason->value,
            'source_type' => $order->getMorphClass(),
            'source_id' => $order->getKey(),
            'order_item_id' => $item->getKey(),
            'user_id' => $actor?->getKey(),
        ]);
    }

    private function recordIncrement(Order $order, OrderItem $item, Model $holder, StockReason $reason, ?User $actor): void
    {
        if ($holder->quantity === null) {
            return;
        }

        if ($this->alreadyRecorded($item, $reason)) {
            return;
        }

        $before = $holder->quantity;
        $after = $before + $item->quantity;

        $holder->update(['quantity' => $after]);

        StockTransaction::query()->create([
            'product_id' => $item->product_id,
            'product_option_combination_id' => $holder instanceof ProductOptionCombination ? $holder->getKey() : null,
            'quantity_before' => $before,
            'quantity_delta' => $item->quantity,
            'quantity_after' => $after,
            'reason' => $reason->value,
            'source_type' => $order->getMorphClass(),
            'source_id' => $order->getKey(),
            'order_item_id' => $item->getKey(),
            'user_id' => $actor?->getKey(),
        ]);
    }

    private function alreadyRecorded(OrderItem $item, StockReason $reason): bool
    {
        return StockTransaction::query()

            ->where('order_item_id', $item->getKey())
            ->where('reason', $reason->value)
            ->exists();
    }
}
