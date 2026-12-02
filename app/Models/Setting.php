<?php

namespace App\Models;

use App\Enums\Currencies;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'data',
    ];

    protected $attributes = [
        'scope' => 'global',
    ];

    protected $hidden = ['scope'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['scope' => 'global']);
    }

    public function getAttribute($key): mixed
    {
        if ($key !== 'data' && ! array_key_exists($key, $this->attributes)) {
            $data = parent::getAttribute('data') ?? [];
            if ($key === 'currency') {
                return Currencies::tryFrom($data['currency'] ?? config('store.currency', 'EGP'));
            }
            if (array_key_exists($key, $data)) {
                return $data[$key];
            }
        }

        return parent::getAttribute($key);
    }

    /** @return array{tax_rate: float, delivery_cost: float} */
    public static function pricingDefaults(): array
    {
        $data = static::query()->where('scope', 'global')->first()?->data ?? [];

        return [
            'tax_rate' => min(100, max(0, (float) ($data['tax_rate'] ?? config('store.tax_rate', 14)))),
            'delivery_cost' => round(max(0, (float) ($data['delivery_cost'] ?? config('store.delivery_cost', 50))), 2),
        ];
    }
}
