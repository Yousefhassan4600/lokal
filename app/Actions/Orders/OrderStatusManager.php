<?php

namespace App\Actions\Orders;

use App\Actions\Stock\StockManager;
use App\Enums\OrderStatusTypes;
use App\Enums\StockReason;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusType;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusManager
{
    public function __construct(
        private readonly StockManager $stockManager,
    ) {}

    public function transition(
        Order $order,
        OrderStatusTypes|OrderStatusType|string $target,
        ?User $actor = null,
        bool $force = false,
    ): OrderStatus {
        return DB::transaction(function () use ($order, $target, $actor, $force): OrderStatus {
            $locked = Order::query()

                ->lockForUpdate()
                ->findOrFail($order->getKey());

            $currentSlug = $this->currentSlug($locked);
            $current = $currentSlug ? OrderStatusTypes::from($currentSlug) : null;

            if ($current?->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => [__('This order is in a terminal state and cannot be updated.')],
                ]);
            }

            $targetEnum = $this->resolveEnum($target);

            if ($current && ! $force && ! $this->can($locked, $targetEnum)) {
                throw ValidationException::withMessages([
                    'status' => [__('Transition from :from to :to is not allowed.', [
                        'from' => $current->value,
                        'to' => $targetEnum->value,
                    ])],
                ]);
            }

            $storeOrderStatusType = $this->resolveStoreType($locked, $targetEnum, $force);

            $status = OrderStatus::query()->create([
                'order_id' => $locked->getKey(),
                'order_status_type_id' => $storeOrderStatusType->getKey(),
            ]);

            $this->applyStockSideEffects($locked, $targetEnum, $actor);

            $locked->refresh();

            return $status;
        });
    }

    public function initialize(Order $order, ?User $actor = null): OrderStatus
    {
        $range = $order->type === 'returned' ? 'returned' : 'orders';

        return $this->transition($order, OrderStatusTypes::initialFor($range), $actor, true);
    }

    /** @return Collection<int, OrderStatusType> */
    public function allowedTransitions(Order $order): Collection
    {
        $currentSlug = $this->currentSlug($order);

        if (! $currentSlug) {
            return new Collection;
        }

        $current = OrderStatusTypes::tryFrom($currentSlug);

        if (! $current || $current->isTerminal()) {
            return new Collection;
        }

        $statuses = $this->activeStoreSequence($order, $current->range());
        $currentIndex = $statuses->search(fn (OrderStatusType $status): bool => $status->slug === $currentSlug);

        if ($currentIndex === false) {
            return new Collection;
        }

        return $statuses
            ->slice($currentIndex + 1)
            ->values();
    }

    /** @return Collection<int, OrderStatusType> */
    private function activeStoreSequence(Order $order, string $range): Collection
    {
        return OrderStatusType::query()

            ->where('is_active', true)
            ->where('range', $range)

            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function can(Order $order, OrderStatusTypes $target): bool
    {
        $currentSlug = $this->currentSlug($order);

        if (! $currentSlug) {
            return false;
        }

        $current = OrderStatusTypes::tryFrom($currentSlug);

        if (! $current || $current->isTerminal() || $target->range() !== $current->range()) {
            return false;
        }

        return $this->allowedTransitions($order)
            ->contains(fn (OrderStatusType $status): bool => $status->slug === $target->value);
    }

    private function resolveEnum(OrderStatusTypes|OrderStatusType|string $target): OrderStatusTypes
    {
        if ($target instanceof OrderStatusTypes) {
            return $target;
        }

        if ($target instanceof OrderStatusType) {
            return OrderStatusTypes::from($target->slug);
        }

        return OrderStatusTypes::from($target);
    }

    private function resolveStoreType(Order $order, OrderStatusTypes $target, bool $force): OrderStatusType
    {
        $storeType = OrderStatusType::query()->where('slug', $target->value)->firstOrFail();

        if (! $force && ! $storeType->is_active) {
            throw ValidationException::withMessages([
                'status' => [__('The status ":status" is not active for this store.', ['status' => $target->value])],
            ]);
        }

        return $storeType;
    }

    private function applyStockSideEffects(Order $order, OrderStatusTypes $target, ?User $actor): void
    {
        $restoreMap = [
            OrderStatusTypes::cancelled->value => StockReason::order_cancelled,
            OrderStatusTypes::rejected->value => StockReason::order_cancelled,
            OrderStatusTypes::return_rejected->value => StockReason::order_cancelled,
            OrderStatusTypes::denied->value => StockReason::order_cancelled,
            OrderStatusTypes::returned->value => StockReason::order_returned,
        ];

        $reason = $restoreMap[$target->value] ?? null;

        if ($reason !== null) {
            $this->stockManager->restoreForOrder($order, $reason, $actor);
        }
    }

    private function currentSlug(Order $order): ?string
    {
        return $order->status()

            ->with([
                'orderStatusType' => fn ($query) => $query,

            ])
            ->first()?->orderStatusType?->slug;
    }
}
