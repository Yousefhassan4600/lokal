<?php

namespace App\Support\Storefront;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;

/** Everything the 3D shop needs: one entry per top-level category with its (and its children's) products. */
class Catalog
{
    public static function categories(): array
    {
        $categories = Category::where('is_active', true)->orderBy('sort')->orderBy('id')->get();
        $roots = $categories->whereNull('parent_id');
        $byParent = $categories->groupBy('parent_id');
        $products = Product::storefrontVisible()
            ->with(['categories:id', 'productOptionCombinations' => fn ($query) => $query->storefrontVisible()
                ->orderBy('id')->with('combinations.productOption.option')])
            ->orderBy('sort')->orderBy('id')
            ->get(['id', 'name', 'image', 'front_image', 'side_image', 'price', 'price_after_discount', 'is_active', 'is_available', 'quantity_level', 'quantity', 'max_num_in_order', 'deleted_at'])
            ->flatMap(function ($product) {
                // One swatch per colour that has its own cut-out image.
                $colors = $product->productOptionCombinations->map(function ($variant) {
                    $color = $variant->combinations->map(fn ($link) => $link->productOption?->option)
                        ->first(fn ($option) => $option?->type === 'color');

                    return $color && $variant->image ? [
                        'name' => $color->name,
                        'hex' => $color->value,
                        'image' => Storage::disk('public')->url($variant->image),
                        'thumb' => showroom_image($variant->image),
                    ] : null;
                })->filter()->unique('hex')->values();
                // Every sellable colour/size combination, so the shop can ask for a size before adding to the bag.
                $variants = $product->productOptionCombinations->map(function ($variant) use ($product) {
                    $options = $variant->combinations->map(fn ($link) => $link->productOption?->option)->filter();
                    $color = $options->first(fn ($option) => $option->type === 'color');
                    $size = $options->first(fn ($option) => $option->type !== 'color');

                    return [
                        'id' => $variant->id,
                        'color' => $color?->value,
                        'size' => $size?->name,
                        'sizeSort' => (int) ($size?->sort ?? 0),
                        'price' => (float) ($variant->price_after_discount ?: $variant->price ?: $product->price),
                        'available' => $product->canBePurchased($variant),
                    ];
                })->sortBy('sizeSort')->values();
                $price = (float) $product->price;
                $sale = (float) $product->price_after_discount;

                return $product->categories->map(fn ($category) => [
                    'category' => $category->id,
                    'id' => $product->id,
                    'name' => $product->name,
                    'image' => $product->image ? Storage::disk('public')->url($product->image) : null,
                    'thumb' => showroom_image($product->image),
                    // Rack photos on their own hanger (tops & pants): front view and side view.
                    'front' => showroom_image($product->front_image),
                    'side' => showroom_image($product->side_image),
                    'price' => $sale > 0 ? $sale : $price,
                    'was' => $sale > 0 && $sale < $price ? $price : null,
                    'colors' => $colors,
                    'variants' => $variants,
                ]);
            })->groupBy('category');

        return $roots->map(function ($root) use ($byParent, $products) {
            $members = collect([$root]);
            for ($index = 0; $index < $members->count(); $index++) {
                foreach ($byParent->get($members[$index]->id, []) as $child) {
                    $members->push($child);
                }
            }

            return [
                'id' => $root->id,
                'name' => $root->name,
                'image' => ($path = $root->banner ?: $root->image) ? Storage::disk('public')->url($path) : null,
                'products' => $members->flatMap(fn ($member) => $products->get($member->id, collect())
                    ->map(fn ($product) => [...$product, 'section' => $member->slug ?: $member->getTranslation('name', 'en')]))
                    ->unique('id')->values(),
            ];
        })->values()->all();
    }
}
