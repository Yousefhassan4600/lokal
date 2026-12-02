<?php

namespace App\Enums;

enum StockReason: string
{
    case order_placed = 'order_placed';
    case order_cancelled = 'order_cancelled';
    case order_returned = 'order_returned';
    case manual_adjustment = 'manual_adjustment';
    case replacement = 'replacement';
}
