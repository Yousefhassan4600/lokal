<?php

namespace Database\Seeders;

use App\Enums\OrderStatusTypes;
use App\Enums\OrderTypes;
use App\Models\OrderStatusType;
use Illuminate\Database\Seeder;

class OrderStatusTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [OrderStatusTypes::pending->value,               ['ar' => 'قيد الانتظار',         'en' => 'Pending'],               1,  OrderTypes::orders->value],
            [OrderStatusTypes::reviewed->value,              ['ar' => 'تمت المراجعة',          'en' => 'Reviewed'],              2,  OrderTypes::orders->value],
            [OrderStatusTypes::preparing->value,             ['ar' => 'جاري التحضير',          'en' => 'Preparing'],             3,  OrderTypes::orders->value],
            [OrderStatusTypes::prepared->value,              ['ar' => 'تم التحضير',            'en' => 'Prepared'],              4,  OrderTypes::orders->value],
            [OrderStatusTypes::out_for_delivery->value,      ['ar' => 'خرج للتوصيل',           'en' => 'Out For Delivery'],      5,  OrderTypes::orders->value],
            [OrderStatusTypes::delivered->value,             ['ar' => 'تم التوصيل',            'en' => 'Delivered'],             6,  OrderTypes::orders->value],
            [OrderStatusTypes::cancelled->value,             ['ar' => 'ملغي',                  'en' => 'Cancelled'],             7,  OrderTypes::orders->value],
            [OrderStatusTypes::rejected->value,              ['ar' => 'مرفوض',                 'en' => 'Rejected'],              8,  OrderTypes::orders->value],
            [OrderStatusTypes::return_request_received->value, ['ar' => 'طلب إرجاع مستلم',   'en' => 'Return Request Received'], 9,  OrderTypes::returned->value],
            [OrderStatusTypes::return_accepted->value,       ['ar' => 'تم قبول الإرجاع',      'en' => 'Return Accepted'],       10, OrderTypes::returned->value],
            [OrderStatusTypes::returning->value,             ['ar' => 'جاري الإرجاع',          'en' => 'Returning'],             11, OrderTypes::returned->value],
            [OrderStatusTypes::returned->value,              ['ar' => 'مرتجع',                 'en' => 'Returned'],              12, OrderTypes::returned->value],
            [OrderStatusTypes::return_rejected->value,       ['ar' => 'تم رفض الإرجاع',       'en' => 'Return Rejected'],       13, OrderTypes::returned->value],
            [OrderStatusTypes::denied->value,                ['ar' => 'مرفوض',                 'en' => 'Denied'],                14, OrderTypes::returned->value],
        ];

        foreach ($types as [$slug, $name, $sort, $range]) {
            OrderStatusType::withoutGlobalScopes()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'range' => $range,
                    'sort' => $sort,
                    'is_active' => true,
                ],
            );
        }
    }
}
