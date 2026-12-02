<?php

namespace App\Enums;

enum OptionTypes: string
{
    case Text = 'text';
    case Number = 'number';
    case Color = 'color';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labels(): array
    {
        return array_column(self::cases(), 'name');
    }
}
