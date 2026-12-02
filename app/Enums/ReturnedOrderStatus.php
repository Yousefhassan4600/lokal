<?php

namespace App\Enums;

enum ReturnedOrderStatus: string
{
    case accepted = 'accepted';
    case rejected = 'rejected';
    case request_received = 'request_received';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labels(): array
    {
        return array_column(self::cases(), 'name');
    }
}
