<?php

namespace App\Enums;

enum OrderKind: string
{
    case sale = 'sale';
    case return = 'return';
    case replacement = 'replacement';
}
