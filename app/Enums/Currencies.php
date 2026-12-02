<?php

namespace App\Enums;

enum Currencies: string
{
    case EGP = 'EGP';
    // case SAR = 'SAR';
    // case AED = 'AED';
    // case KWD = 'KWD';
    // case QAR = 'QAR';
    // case BHD = 'BHD';
    // case OMR = 'OMR';
    // case JOD = 'JOD';
    // case LBP = 'LBP';
    // case EUR = 'EUR';
    // case USD = 'USD';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labels(): array
    {
        return array_combine(self::values(), self::values());
    }
}
