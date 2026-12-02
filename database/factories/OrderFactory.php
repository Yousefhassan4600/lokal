<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subTotal = fake()->randomFloat(2, 50, 5000);

        return [
            'sub_total' => $subTotal,
            'total' => $subTotal,
            'is_paid' => true,
            'ordered_from' => 'website',
        ];
    }
}
