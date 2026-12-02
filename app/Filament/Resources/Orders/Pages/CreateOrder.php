<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Base\Pages\BaseCreateRecord;
use App\Filament\Resources\Orders\OrderResource;
use App\Services\Orders\PlaceOrder;
use Illuminate\Database\Eloquent\Model;

class CreateOrder extends BaseCreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(PlaceOrder::class)->handle($data);
    }
}
