<?php

namespace App\Filament\Base;

use Filament\Resources\Resource;
use Illuminate\Support\Str;

abstract class BaseResource extends Resource
{
    protected static bool $isScopedToTenant = false;

    public static function getModelLabel(): string
    {
        return __(Str::headline(class_basename(static::getModel())));
    }

    public static function getPluralModelLabel(): string
    {
        return __(Str::plural(Str::headline(class_basename(static::getModel()))));
    }
}
