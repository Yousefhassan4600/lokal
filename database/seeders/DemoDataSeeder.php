<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call([SettingsSeeder::class, CountrySeeder::class, CitySeeder::class, AreaSeeder::class, OrderStatusTypeSeeder::class, PaymentMethodSeeder::class, CategorySeeder::class, OptionSeeder::class, ProductSeeder::class]);
        });
    }
}
