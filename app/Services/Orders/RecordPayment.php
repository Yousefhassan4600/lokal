<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecordPayment
{
    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->is_paid) {
                return;
            }
            PaymentTransaction::create(['order_id' => $locked->id, 'payment_transaction_number' => 'MANUAL-'.strtoupper((string) Str::ulid()), 'amount' => $locked->amount_due, 'status' => 'success', 'payment_method' => $locked->paymentMethod?->slug ?? 'manual']);
            $locked->update(['is_paid' => true]);
        });
    }
}
