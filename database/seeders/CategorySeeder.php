<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $children = [['top-wear', 'Top Wear', 'ملابس علوية'], ['pants', 'Pants', 'بناطيل'], ['shoes', 'Shoes', 'أحذية']];
        foreach ([['men', 'Men', 'رجالي'], ['woman', 'Woman', 'حريمي'], ['kids', 'Kids', 'أطفال']] as $index => [$slug,$english,$arabic]) {
            $parent = Category::firstOrCreate(['slug' => $slug], ['name' => ['en' => $english, 'ar' => $arabic], 'sort' => $index + 1, 'is_active' => true, 'is_home_screen' => true]);
            foreach ($children as $sort => [$suffix,$en,$ar]) {
                Category::firstOrCreate(['slug' => $slug.'-'.$suffix], ['parent_id' => $parent->id, 'name' => ['en' => $en, 'ar' => $ar], 'sort' => $sort + 1, 'is_active' => true, 'is_home_screen' => true]);
            }
        }
    }
}
