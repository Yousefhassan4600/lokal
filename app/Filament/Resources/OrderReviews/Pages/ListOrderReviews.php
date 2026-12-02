<?php

namespace App\Filament\Resources\OrderReviews\Pages;

use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Resources\OrderReviews\OrderReviewResource;

class ListOrderReviews extends BaseListRecords
{
    protected static string $resource = OrderReviewResource::class;

    protected function hasCreateAction(): bool
    {
        return false;
    }
}
