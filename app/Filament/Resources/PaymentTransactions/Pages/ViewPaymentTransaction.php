<?php

namespace App\Filament\Resources\PaymentTransactions\Pages;

use App\Filament\Base\Pages\BaseViewRecord;
use App\Filament\Resources\PaymentTransactions\PaymentTransactionResource;

class ViewPaymentTransaction extends BaseViewRecord
{
    protected static string $resource = PaymentTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
