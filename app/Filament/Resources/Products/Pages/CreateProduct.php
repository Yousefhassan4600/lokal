<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Base\Pages\BaseCreateRecord;
use App\Filament\Resources\Products\ProductResource;
use App\Models\ProductOption;
use App\Models\ProductOptionCombination;
use App\Models\ProductOptionCombinationId;
use Illuminate\Support\Arr;

class CreateProduct extends BaseCreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        $record = $this->getRecord();
        $data = $this->form->getState();

        if ($record->quantity_level === 'product') {
            ProductOptionCombination::create([
                'product_id' => $record->id,
                'price' => $record->price ?? 0,
                'cost_price' => $record->cost_price ?? 0,
                'sku' => $record->sku,
                'quantity' => $record->quantity ?? 0,
                'min_quantity' => $record->min_quantity ?? 0,
                'max_num_in_order' => $record->max_num_in_order,
                'discount_type' => $record->discount_type,
                'discount_value' => $record->discount_value ?? 0,
                'price_after_discount' => $record->price_after_discount ?? 0,
                'is_active' => (bool) $record->is_active,
                'is_available' => (bool) $record->is_available,
            ]);

            return;
        }

        // 1. Process Product Options
        if (! empty($data['options_data'])) {
            // Delete existing options if any (though unlikely for create)
            $record->productOptions()->delete();

            foreach ($data['options_data'] as $optionItem) {
                if (! empty($optionItem['values'])) {
                    foreach ($optionItem['values'] as $valueId) {
                        ProductOption::create([
                            'product_id' => $record->id,
                            'option_id' => $valueId, // The specific value (e.g. Red, XL ID)
                            'price' => 0, // Parent option usually doesn't hold price in this model
                        ]);
                    }
                }
            }
        }

        // 2. Process Variants (Combinations)
        if (! empty($data['variants_data'])) {
            // Delete existing combinations
            $record->productOptionCombinations()->each(function ($combination) {
                $combination->combinations()->delete();
                $combination->delete();
            });

            foreach ($data['variants_data'] as $variantData) {
                $combination = ProductOptionCombination::create([
                    'product_id' => $record->id,
                    'image' => is_array($variantData['image']) ? (Arr::first($variantData['image']) ?? null) : $variantData['image'],
                    'price' => $variantData['price'] ?? 0,
                    'cost_price' => $variantData['cost_price'] ?? 0,
                    'sku' => $variantData['sku'] ?? null,
                    'quantity' => $variantData['quantity'] ?? 0,
                    'min_quantity' => $variantData['min_quantity'] ?? 0,
                    'max_num_in_order' => $variantData['max_num_in_order'] ?? null,
                    'discount_type' => $variantData['discount_type'] ?? null,
                    'discount_value' => $variantData['discount_value'] ?? 0,
                    'price_after_discount' => $variantData['price_after_discount'] ?? 0,
                    'is_active' => (bool) ($variantData['is_active'] ?? true),
                    'is_available' => (bool) ($variantData['is_available'] ?? true),
                ]);

                if (! empty($variantData['signatures'])) {
                    $signatures = is_array($variantData['signatures']) ? $variantData['signatures'] : explode('-', $variantData['signatures']);
                    foreach ($signatures as $optionValueId) {
                        // Find the ProductOption record we just created/matched
                        $productOption = ProductOption::query()

                            ->where('product_id', $record->id)
                            ->where('option_id', $optionValueId)
                            ->first();

                        if ($productOption) {
                            ProductOptionCombinationId::create([
                                'product_combination_id' => $combination->id,
                                'product_option_id' => $productOption->id,
                            ]);
                        }
                    }
                }
            }
        } else {
            // Create default combination if no options selected
            ProductOptionCombination::create([
                'product_id' => $record->id,
                'price' => $data['price'] ?? 0,
                'cost_price' => $data['cost_price'] ?? 0,
                'sku' => $data['sku'] ?? null,
                'quantity' => $data['quantity'] ?? 0,
                'min_quantity' => $data['min_quantity'] ?? 0,
                'max_num_in_order' => $data['max_num_in_order'] ?? null,
                'discount_type' => $data['discount_type'] ?? null,
                'discount_value' => $data['discount_value'] ?? 0,
                'price_after_discount' => $data['price_after_discount'] ?? 0,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_available' => (bool) ($data['is_available'] ?? true),
            ]);
        }
    }
}
