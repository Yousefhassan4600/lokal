<?php

namespace App\Enums;

enum OrderItemRole: string
{
    case sale = 'sale';
    case returnIn = 'return_in';
    case replacementOut = 'replacement_out';
}
