<?php

namespace Database\Seeders;

use App\Models\Option;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OptionSeeder extends Seeder
{
    public function run(): void
    {
        $size = Option::firstOrCreate(['slug' => 'size', 'parent_id' => null], ['name' => ['en' => 'Size', 'ar' => 'المقاس'], 'type' => 'text', 'sort' => 1, 'is_active' => true]);
        foreach (array_merge(['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'], array_map('strval', range(30, 50))) as $sort => $value) {
            Option::firstOrCreate(['parent_id' => $size->id, 'slug' => 'size-'.strtolower($value)], ['name' => ['en' => $value, 'ar' => $value], 'value' => $value, 'type' => 'text', 'sort' => $sort + 1, 'is_active' => true]);
        }
        $color = Option::firstOrCreate(['slug' => 'color', 'parent_id' => null], ['name' => ['en' => 'Color', 'ar' => 'اللون'], 'type' => 'color', 'sort' => 2, 'is_active' => true]);
        foreach (json_decode(file_get_contents(database_path('seeders/data/colors.json')), true, 512, JSON_THROW_ON_ERROR) as $sort => [$en,$ar,$hex]) {
            Option::firstOrCreate(['parent_id' => $color->id, 'slug' => 'color-'.Str::slug($en)], ['name' => ['en' => $en, 'ar' => $ar], 'value' => $hex, 'type' => 'color', 'sort' => $sort + 1, 'is_active' => true]);
        }
    }
}
