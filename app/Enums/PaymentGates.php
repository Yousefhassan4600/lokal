<?php

namespace App\Enums;

enum PaymentGates: string
{
    case cod = 'cod';
    case wallet = 'wallet';
    case bankTransfer = 'bank_transfer';
    case instapay = 'instapay';
    case mobileWallet = 'mobile_wallet';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labels(): array
    {
        return array_column(self::cases(), 'name');
    }
}
