<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\StorePage;
use App\Support\Storefront\StoreData;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One order: status history, items, delivery address, payment and totals. */
class OrderDetails extends Component
{
    use StorePage;

    #[Locked]
    public int $orderId;

    public function mount(string $locale, int $orderId): void
    {
        $this->locale = $locale;
        app()->setLocale($locale);
        $this->orderId = $orderId;
    }

    public function render()
    {
        $order = auth('customer')->user()->orders()
            ->with(['paymentMethod', 'orderStatuses' => fn ($query) => $query->with('orderStatusType')->oldest('id'),
                'orderItems.product', 'orderItems.productOptionCombination.combinations.productOption.option'])
            ->findOrFail($this->orderId);
        $address = $order->deliveryAddress();
        $last = $order->orderStatuses->last()?->orderStatusType;

        return view('livewire.store.order-details', [
            'currency' => store_currency_label(),
            'order' => [
                'invoice' => $order->invoice_number,
                'date' => $order->created_at?->translatedFormat('j M Y, g:i A'),
                'status' => $last?->name,
                'slug' => $last?->slug,
                'history' => $order->orderStatuses->map(fn ($status) => [
                    'name' => $status->orderStatusType?->name,
                    'at' => $status->created_at?->translatedFormat('j M, g:i A'),
                ])->all(),
                'items' => $order->orderItems->map(fn ($item) => [
                    ...StoreData::item($item->productOptionCombination, $item->product),
                    'quantity' => (int) $item->quantity, 'price' => (float) $item->final_price, 'total' => (float) $item->total,
                ])->all(),
                'address' => $address ? StoreData::address($address) : null,
                'payment' => $order->paymentMethod?->name,
                'paid' => (bool) $order->is_paid,
                'notes' => $order->notes,
                'subtotal' => (float) $order->sub_total, 'discount' => (float) $order->coupon_discount,
                'delivery' => (float) $order->delivery_cost, 'fee' => (float) $order->cod,
                'tax' => (float) $order->tax, 'total' => (float) $order->total,
            ],
        ]);
    }
}
