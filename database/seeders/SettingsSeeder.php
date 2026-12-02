<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $setting = Setting::current();
        $setting->update(['data' => array_replace(['name' => 'LOKAL', 'email' => null, 'phone' => null, 'logo' => 'settings/logo.png', 'transparent_logo' => 'settings/transparent_logo.png', 'showroom_model' => null, 'tax_rate' => 14, 'delivery_cost' => 50], $setting->data ?? [])]);
    }
}
