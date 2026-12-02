<?php

namespace App\Filament\Resources\CouponRedemptions\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\CouponRedemptions\CouponRedemptionResource;

class ListCouponRedemptions extends BaseListRecords
{
    protected static string $resource = CouponRedemptionResource::class;

    protected function hasCreateAction(): bool
    {
        return false;
    }
}
