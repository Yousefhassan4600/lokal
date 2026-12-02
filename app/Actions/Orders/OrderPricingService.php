<?php

namespace App\Actions\Orders;

class OrderPricingService
{
    public function includedTax(float $taxableTotal, float $rate): float
    {
        return $rate > 0 ? round($taxableTotal * $rate / (100 + $rate), 2) : 0.0;
    }
}
