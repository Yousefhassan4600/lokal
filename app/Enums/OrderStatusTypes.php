<?php

namespace App\Enums;

enum OrderStatusTypes: string
{
    case pending = 'pending';
    case reviewed = 'reviewed';
    case preparing = 'preparing';
    case prepared = 'prepared';
    case out_for_delivery = 'out_for_delivery';
    case delivered = 'delivered';
    case cancelled = 'cancelled';
    case rejected = 'rejected';
    case return_request_received = 'return_request_received';
    case return_accepted = 'return_accepted';
    case returning = 'returning';
    case returned = 'returned';
    case return_rejected = 'return_rejected';
    case denied = 'denied';

    public function range(): string
    {
        return match ($this) {
            self::return_request_received,
            self::return_accepted,
            self::returning,
            self::returned,
            self::return_rejected,
            self::denied => OrderTypes::returned->value,
            default => OrderTypes::orders->value,
        };
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::delivered,
            self::cancelled,
            self::rejected,
            self::returned,
            self::return_rejected,
            self::denied => true,
            default => false,
        };
    }

    /** @return self[] */
    public function allowedNext(): array
    {
        return match ($this) {
            self::pending => [self::reviewed, self::cancelled, self::rejected],
            self::reviewed => [self::preparing, self::cancelled, self::rejected],
            self::preparing => [self::prepared, self::cancelled],
            self::prepared => [self::out_for_delivery, self::cancelled],
            self::out_for_delivery => [self::delivered, self::cancelled],
            self::return_request_received => [self::return_accepted, self::return_rejected, self::denied],
            self::return_accepted => [self::returning],
            self::returning => [self::returned],
            default => [],
        };
    }

    public static function initialFor(string $range): self
    {
        return $range === OrderTypes::returned->value
            ? self::return_request_received
            : self::pending;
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
