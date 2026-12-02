<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Stock\StockManager;
use App\Enums\OrderItemRole;
use App\Enums\OrderKind;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemAddition;
use App\Models\ProductAddition;
use App\Models\ProductOptionCombination;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateReturnOrderAction
{
    public function __construct(
        private readonly OrderStatusManager $statuses,
        private readonly StockManager $stock,
        private readonly OrderPricingService $pricing,
    ) {}

    /**
     * @param  array<array{order_item_id: int, quantity: int}>  $items
     * @param  array<array{product_option_combination_id: int, quantity: int, addition_ids?: array<int>}>  $replacementItems
     * @param  array<UploadedFile>  $attachments
     */
    public function handle(
        Order $parent,
        OrderKind $kind,
        array $items,
        ?string $reason,
        ?User $actor,
        array $replacementItems = [],
        array $attachments = [],
        string $orderedFrom = 'web',
    ): Order {
        return DB::transaction(function () use ($parent, $kind, $items, $reason, $actor, $replacementItems, $attachments, $orderedFrom): Order {
            $parent = Order::query()->lockForUpdate()->findOrFail($parent->getKey());
            $this->assertRequestAllowed($parent, $kind, $replacementItems);
            $parentItems = $parent->orderItems()->with('orderItemAdditions')->get()->keyBy('id');
            $usedQuantities = $this->usedReturnQuantities($parent);
            $returnLines = [];
            $returnValue = 0.0;

            foreach ($items as $requested) {
                $parentItem = $parentItems->get((int) $requested['order_item_id']);
                $quantity = (int) $requested['quantity'];
                $available = $parentItem ? $parentItem->quantity - ($usedQuantities[$parentItem->id] ?? 0) : 0;
                if (! $parentItem || $quantity < 1 || $quantity > $available) {
                    throw ValidationException::withMessages(['items' => [__('The requested return quantity is not available.')]]);
                }
                $lineValue = round(($parentItem->getTotalWithAdditions() / max(1, $parentItem->quantity)) * $quantity, 2);
                $returnValue += $lineValue;
                $returnLines[] = compact('parentItem', 'quantity', 'lineValue');
            }

            [$outgoingLines, $replacementValue] = $this->replacementLines($parent, $replacementItems);
            $amountDue = max(0, round($replacementValue - $returnValue, 2));
            $refundDue = max(0, round($returnValue - $replacementValue, 2));
            $child = Order::query()->create([
                'customer_id' => $parent->customer_id, 'address_id' => $parent->address_id,
                'address_snapshot' => $parent->address_snapshot,
                'parent_order_id' => $parent->getKey(), 'payment_method_id' => $parent->payment_method_id,
                'kind' => $kind, 'type' => 'returned', 'sub_total' => $replacementValue,
                'coupon_discount' => min($returnValue, $replacementValue), 'tax_rate' => $parent->tax_rate ?? 0,
                'tax' => $this->pricing->includedTax($amountDue, (float) ($parent->tax_rate ?? 0)), 'total' => $amountDue,
                'paid_from_wallet' => 0, 'delivery_cost' => 0, 'cod' => 0, 'is_paid' => $amountDue <= 0,
                'ordered_from' => $orderedFrom, 'notes' => $reason,
            ]);

            foreach ($returnLines as $line) {
                $this->createSnapshotLine($child, $line['parentItem'], $line['quantity'], $line['lineValue']);
            }
            foreach ($outgoingLines as $line) {
                $this->createReplacementLine($child, $line);
            }
            if ($kind === OrderKind::replacement) {
                $this->stock->reserveForOrder($child, $actor);
            }
            $this->statuses->initialize($child, $actor);

            return $child->load(['orderItems.orderItemAdditions.productAddition.addition', 'status.orderStatusType']);
        });
    }

    private function assertRequestAllowed(Order $parent, OrderKind $kind, array $replacementItems): void
    {
        $statusSlug = $parent->status()
            ->with(['orderStatusType' => fn ($query) => $query, 'orderStatusType'])
            ->first()?->orderStatusType?->slug;

        if ($parent->kind !== OrderKind::sale || $statusSlug !== 'delivered') {
            throw ValidationException::withMessages(['order' => [__('Only delivered sale orders can be returned or replaced.')]]);
        }
        $parent->loadMissing(['deliveredStatus']);

        if (! $parent->isReturnRequestWindowOpen($kind)) {
            throw ValidationException::withMessages(['order' => [__('The return or replacement period has ended.')]]);
        }
        if ($kind === OrderKind::replacement && $replacementItems === []) {
            throw ValidationException::withMessages(['replacement_items' => [__('Select at least one replacement item.')]]);
        }
    }

    private function usedReturnQuantities(Order $parent): array
    {
        $activeChildIds = Order::query()

            ->where('parent_order_id', $parent->getKey())
            ->with([
                'status' => fn ($query) => $query,
                'status.orderStatusType' => fn ($query) => $query,
                'status.orderStatusType',
            ])
            ->get()
            ->reject(fn (Order $child): bool => in_array(
                $child->status?->orderStatusType?->slug,
                ['return_rejected', 'denied'],
                true,
            ))
            ->modelKeys();

        if ($activeChildIds === []) {
            return [];
        }

        return OrderItem::query()
            ->where('line_role', OrderItemRole::returnIn->value)
            ->whereIn('order_id', $activeChildIds)
            ->selectRaw('parent_order_item_id, SUM(quantity) as used_quantity')->groupBy('parent_order_item_id')
            ->pluck('used_quantity', 'parent_order_item_id')->map(fn ($value) => (int) $value)->all();
    }

    private function replacementLines(Order $parent, array $items): array
    {
        $lines = [];
        $total = 0.0;
        foreach ($items as $item) {
            $combination = ProductOptionCombination::query()->with('product')->where('is_active', true)->where('is_available', true)->findOrFail($item['product_option_combination_id']);
            $quantity = (int) $item['quantity'];
            $additions = ProductAddition::query()->where('product_id', $combination->product_id)->whereIn('id', $item['addition_ids'] ?? [])->get();
            $lineTotal = round(((float) ($combination->price_after_discount ?? $combination->price) + (float) $additions->sum('price')) * $quantity, 2);
            $total += $lineTotal;
            $lines[] = compact('combination', 'quantity', 'additions', 'lineTotal');
        }

        return [$lines, round($total, 2)];
    }

    private function createSnapshotLine(Order $order, OrderItem $parent, int $quantity, float $total): void
    {
        $additionsTotal = (float) $parent->orderItemAdditions->sum('price') * $quantity;
        $productTotal = $total - $additionsTotal;
        $item = OrderItem::query()->create(['order_id' => $order->getKey(), 'parent_order_item_id' => $parent->getKey(), 'line_role' => OrderItemRole::returnIn, 'product_id' => $parent->product_id, 'product_option_combination_id' => $parent->product_option_combination_id, 'price' => $parent->price, 'final_price' => $parent->final_price, 'cost_price' => $parent->cost_price, 'quantity' => $quantity, 'sub_total' => $productTotal, 'total' => $productTotal]);
        foreach ($parent->orderItemAdditions as $addition) {
            OrderItemAddition::query()->create(['order_item_id' => $item->getKey(), 'product_addition_id' => $addition->product_addition_id, 'price' => $addition->price]);
        }
    }

    private function createReplacementLine(Order $order, array $line): void
    {
        $combination = $line['combination'];
        $productTotal = (float) ($combination->price_after_discount ?? $combination->price) * $line['quantity'];
        $item = OrderItem::query()->create(['order_id' => $order->getKey(), 'line_role' => OrderItemRole::replacementOut, 'product_id' => $combination->product_id, 'product_option_combination_id' => $combination->getKey(), 'price' => $combination->price, 'final_price' => $combination->price_after_discount ?? $combination->price, 'quantity' => $line['quantity'], 'sub_total' => $productTotal, 'total' => $productTotal]);
        foreach ($line['additions'] as $addition) {
            OrderItemAddition::query()->create(['order_item_id' => $item->getKey(), 'product_addition_id' => $addition->getKey(), 'price' => $addition->price]);
        }
    }
}
