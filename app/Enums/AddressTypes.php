<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AddressTypes: string implements HasLabel
{
    case home = 'home';
    case work = 'work';
    case other = 'other';

    public function getLabel(): ?string
    {
        return __($this->name);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function labels(): array
    {
        return array_column(self::cases(), 'name');
    }
}
