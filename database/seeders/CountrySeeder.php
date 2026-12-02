<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        Country::firstOrCreate(['code' => 'EG'], ['name' => ['ar' => 'مصر', 'en' => 'Egypt'], 'dial' => '+20', 'num_phone_digits' => 10, 'is_active' => true]);
    }
}
