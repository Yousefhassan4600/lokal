<?php

namespace App\Filament\Resources\PaymentTransactions\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\PaymentTransactions\PaymentTransactionResource;

class ListPaymentTransactions extends BaseListRecords
{
    protected static string $resource = PaymentTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
