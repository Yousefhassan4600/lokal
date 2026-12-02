<?php

namespace App\Enums;

enum OrderTypes: string
{
    case orders = 'orders';
    case returned = 'returned';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labels(): array
    {
        return array_column(self::cases(), 'name');
    }
}
