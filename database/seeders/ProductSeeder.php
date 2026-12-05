<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionCombination;
use App\Models\ProductOptionCombinationId;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('seeders/data/products.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($rows as $sort => $row) {
            $category = Category::where('slug', $row['category'])->firstOrFail();
            $sku = 'LOK-' . $row['code'];
            $product = Product::firstOrCreate(['slug' => Str::slug($sku)], ['name' => $row['name'], 'description' => $row['description'], 'sku' => $sku, 'sort' => $sort + 1, 'price' => $row['price'], 'price_after_discount' => $row['price'], 'cost_price' => round($row['price'] * 0.55, 2), 'quantity_level' => 'options', 'quantity' => null, 'min_quantity' => 3, 'max_num_in_order' => 5, 'is_active' => true, 'is_available' => true, 'is_home_screen' => true]);
            $rackImages = [];
            foreach (['front_image', 'side_image'] as $field) {
                if (array_key_exists($field, $row)
                    && ($row[$field] === null || Storage::disk('public')->exists($row[$field]))) {
                    $rackImages[$field] = $row[$field];
                }
            }
            if ($rackImages !== []) {
                $product->update($rackImages);
            }
            $product->categories()->syncWithoutDetaching([$category->id]);
            foreach ($row['sizes'] as $size) {
                $sizeOption = Option::where('slug', 'size-' . strtolower($size))->firstOrFail();
                $productSize = ProductOption::firstOrCreate(['product_id' => $product->id, 'option_id' => $sizeOption->id], ['price' => 0]);
                foreach ($row['colors'] as $color) {
                    $colorOption = Option::where('slug', 'color-' . $color)->firstOrFail();
                    $productColor = ProductOption::firstOrCreate(['product_id' => $product->id, 'option_id' => $colorOption->id], ['price' => 0]);
                    $price = $row['price'] + (in_array($size, ['XXL', 'XXXL'], true) ? 20 : 0);
                    $variant = ProductOptionCombination::firstOrCreate(['product_id' => $product->id, 'sku' => $sku . '-' . strtoupper($size) . '-' . strtoupper($color)], ['price' => $price, 'price_after_discount' => $price, 'cost_price' => round($price * 0.55, 2), 'quantity' => 20, 'min_quantity' => 3, 'max_num_in_order' => 5, 'is_active' => true, 'is_available' => true]);
                    $image = $row['color_images'][$color] ?? 'products/variants/' . strtolower(strtok($row['code'], '-')) . '/' . strtolower($row['code']) . '/' . $color . '.png';
                    if ((isset($row['color_images'][$color]) || blank($variant->image)) && Storage::disk('public')->exists($image)) {
                        $variant->update(['image' => $image]);
                    }
                    foreach ([$productSize, $productColor] as $productOption) {
                        ProductOptionCombinationId::firstOrCreate(['product_combination_id' => $variant->id, 'product_option_id' => $productOption->id]);
                    }
                }
            }
            $firstVariant = ProductOptionCombination::where('product_id', $product->id)
                ->whereNull('deleted_at')->orderBy('id')->first();
            if ((isset($row['image']) || blank($product->image)) && filled($firstVariant?->image)) {
                $product->update(['image' => $firstVariant->image]);
            }
        }
    }
}
