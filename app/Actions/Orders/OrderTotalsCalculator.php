<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Models\Order;

class OrderTotalsCalculator
{
    /**
     * Recalculate order totals from its items.
     *
     * @return array{sub_total: float, tax: float, total: float}
     */
    public function handle(Order $order, bool $persist = true): array
    {
        $itemsSubtotal = (float) $order->orderItems()

            ->with(['orderItemAdditions' => fn ($query) => $query])
            ->get()
            ->sum(fn ($item): float => (float) $item->sub_total + (float) $item->additions_total);

        $couponDiscount = min($itemsSubtotal, (float) ($order->coupon_discount ?? 0));
        $taxableBase = max(0, $itemsSubtotal - $couponDiscount);
        $taxAmount = app(OrderPricingService::class)->includedTax($taxableBase, (float) ($order->tax_rate ?? 0));
        $total = max(0, $taxableBase + (float) ($order->delivery_cost ?? 0) + (float) ($order->cod ?? 0));

        $result = [
            'sub_total' => $itemsSubtotal,
            'tax' => $taxAmount,
            'total' => $total,
        ];

        if ($persist) {
            $order->update($result);
        }

        return $result;
    }
}
