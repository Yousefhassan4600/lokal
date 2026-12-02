<?php

namespace App\Enums;

enum PlanBillingType: string
{
    case FixedFee = 'fixed_fee';
    case OrderPercentage = 'order_percentage';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }

    public function label(): string
    {
        return match ($this) {
            self::FixedFee => __('Fixed fee'),
            self::OrderPercentage => __('Percentage of each order'),
        };
    }
}
