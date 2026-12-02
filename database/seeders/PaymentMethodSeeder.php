<?php

namespace Database\Seeders;

use App\Enums\PaymentGates;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        foreach (
            [
                [PaymentGates::cod->value, ['ar' => 'الدفع عند الاستلام', 'en' => 'Cash On Delivery'], 1, false, 'payment-methods/cash.png'],
                [PaymentGates::wallet->value, ['ar' => 'محفظة', 'en' => 'Wallet'], 2, false, 'payment-methods/wallet.png'],
                [PaymentGates::instapay->value, ['ar' => 'إنستاباي', 'en' => 'Instapay'], 3, true, 'payment-methods/insta.png'],
                [PaymentGates::mobileWallet->value, ['ar' => 'المحفظة الإلكترونية', 'en' => 'Mobile Wallet'], 4, true, 'payment-methods/ewallet.png'],
                [PaymentGates::bankTransfer->value, ['ar' => 'التحويل البنكي', 'en' => 'Bank Transfer'], 5, true, 'payment-methods/bank.png'],
            ] as [$slug, $name, $sort, $require_confirmation, $image]
        ) {
            PaymentMethod::firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort' => $sort,
                'is_active' => true,
                'require_confirmation' => $require_confirmation,
                'image' => $image,
            ]);
        }
    }
}
