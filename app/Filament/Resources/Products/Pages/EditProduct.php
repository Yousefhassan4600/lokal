<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionCombination;
use App\Models\ProductOptionCombinationId;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;

class EditProduct extends BaseEditRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        // 1. Reconstruct options_data
        $productOptions = ProductOption::query()

            ->where('product_id', $record->id)
            ->with([
                'option' => fn ($query) => $query,
                'option.parent' => fn ($query) => $query,
            ])
            ->get();

        $groupedOptions = [];
        foreach ($productOptions as $po) {
            if ($po->option && $po->option->parent_id) {
                $parentId = $po->option->parent_id;
                if (! isset($groupedOptions[$parentId])) {
                    $groupedOptions[$parentId] = [
                        'option_id' => $parentId,
                        'values' => [],
                    ];
                }
                $groupedOptions[$parentId]['values'][] = $po->option_id;
            }
        }
        $data['options_data'] = array_values($groupedOptions);

        // 2. Reconstruct variants_data
        $combinations = ProductOptionCombination::query()

            ->where('product_id', $record->id)
            ->with([
                'combinations' => fn ($query) => $query,
                'combinations.productOption' => fn ($query) => $query,
                'combinations.productOption.option' => fn ($query) => $query,
            ])
            ->get();

        $variantsData = [];
        foreach ($combinations as $combo) {
            $signatures = [];
            $names = [];

            foreach ($combo->combinations as $comboId) {
                if ($comboId->productOption && $comboId->productOption->option) {
                    $signatures[] = (string) $comboId->productOption->option_id;
                    $names[] = $comboId->productOption->option->name;
                }
            }

            $variantsData[] = [
                'name' => implode(' - ', $names),
                'price' => $combo->price,
                'cost_price' => $combo->cost_price,
                'price_after_discount' => $combo->price_after_discount,
                'discount_type' => $combo->discount_type,
                'discount_value' => $combo->discount_value,
                'sku' => $combo->sku,
                'quantity' => $combo->quantity,
                'min_quantity' => $combo->min_quantity,
                'is_active' => (bool) $combo->is_active,
                'is_available' => (bool) $combo->is_available,
                'image' => $combo->image ? (is_array($combo->image) ? $combo->image : [$combo->image]) : [],
                'signatures' => $signatures,
            ];
        }
        $data['variants_data'] = $variantsData;

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        $data = $this->form->getState();

        if (($record->quantity_level ?? $data['quantity_level'] ?? null) === 'product') {
            $this->syncProductLevelCombination($record);

            return;
        }

        // 1. Process Product Options
        $currentOptionIds = [];
        if (! empty($data['options_data'])) {
            // Collect all option value IDs from the form
            foreach ($data['options_data'] as $optionItem) {
                if (! empty($optionItem['values'])) {
                    foreach ($optionItem['values'] as $valueId) {
                        $currentOptionIds[] = $valueId;

                        // Check if this product option already exists
                        $existingOption = ProductOption::query()

                            ->where('product_id', $record->id)
                            ->where('option_id', $valueId)
                            ->first();

                        if (! $existingOption) {
                            ProductOption::create([
                                'product_id' => $record->id,
                                'option_id' => $valueId,
                                'price' => 0,
                            ]);
                        }
                    }
                }
            }
            // Delete removed options
            ProductOption::query()

                ->where('product_id', $record->id)
                ->whereNotIn('option_id', $currentOptionIds)
                ->delete();
        } else {
            // Logic when options_data is empty (remove all)
            // However, if options_data key is set but empty, we remove
            // If key is not set (e.g. not in that step), we do nothing?
            // Form state usually has defaults.
            if (isset($data['options_data'])) {
                ProductOption::query()

                    ->where('product_id', $record->id)
                    ->delete();
            }
        }

        // 2. Process Variants (Combinations)
        if (isset($data['options_data'])) {
            $processedCombinationIds = [];

            if (! empty($data['variants_data'])) {
                foreach ($data['variants_data'] as $variantData) {
                    $signatures = [];
                    if (! empty($variantData['signatures'])) {
                        $signatures = is_array($variantData['signatures']) ? $variantData['signatures'] : explode('-', $variantData['signatures']);
                        sort($signatures); // Ensure consistent order for comparison
                    }

                    // Find existing combination with this signature
                    $existingCombination = null;

                    // Get all combinations for this product
                    $potentialCombinations = ProductOptionCombination::query()

                        ->where('product_id', $record->id)
                        ->with([
                            'combinations' => fn ($query) => $query,
                            'combinations.productOption' => fn ($query) => $query,
                        ])
                        ->get();

                    foreach ($potentialCombinations as $potential) {
                        $potentialSignatures = [];
                        foreach ($potential->combinations as $c) {
                            if ($c->productOption) {
                                $potentialSignatures[] = (string) $c->productOption->option_id;
                            }
                        }
                        sort($potentialSignatures);

                        if ($signatures == $potentialSignatures) {
                            $existingCombination = $potential;
                            break;
                        }
                    }

                    if ($existingCombination) {
                        $existingCombination->update([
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
                        $processedCombinationIds[] = $existingCombination->id;
                    } else {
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

                        if (! empty($signatures)) {
                            foreach ($signatures as $optionValueId) {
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
                        $processedCombinationIds[] = $combination->id;
                    }
                }

                // Delete combinations not in $processedCombinationIds
                $toDelete = $record->productOptionCombinations()->whereNotIn('id', $processedCombinationIds)->get();
                foreach ($toDelete as $del) {
                    $del->combinations()->delete();
                    $del->delete();
                }
            } else {
                // No variants. If no options, check for default combination.
                if (empty($data['options_data'])) {
                    $defaultCombo = $record->productOptionCombinations()->doesntHave('combinations')->first();

                    if (! $defaultCombo) {
                        // Fallback check: first one?
                        $defaultCombo = $record->productOptionCombinations()->first();
                    }

                    if ($defaultCombo) {
                        $defaultCombo->update([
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
                        // Ensure it has no associations
                        $defaultCombo->combinations()->delete();
                        $processedCombinationIds[] = $defaultCombo->id;
                    } else {
                        // Create default
                        $combination = ProductOptionCombination::create([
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
                        $processedCombinationIds[] = $combination->id;
                    }

                    // Cleanup extras
                    $toDelete = $record->productOptionCombinations()->whereNotIn('id', $processedCombinationIds)->get();
                    foreach ($toDelete as $del) {
                        $del->combinations()->delete();
                        $del->delete();
                    }
                } else {
                    // Options exist but no variants? Should effectively delete all combinations?
                    $toDelete = $record->productOptionCombinations()->whereNotIn('id', $processedCombinationIds)->get();
                    foreach ($toDelete as $del) {
                        $del->combinations()->delete();
                        $del->delete();
                    }
                }
            }
        }
    }

    private function syncProductLevelCombination(Product $record): void
    {
        ProductOption::query()

            ->where('product_id', $record->id)
            ->delete();

        $combinations = ProductOptionCombination::query()

            ->where('product_id', $record->id)
            ->with([
                'combinations' => fn ($query) => $query,
            ])
            ->orderBy('id')
            ->get();

        $defaultCombination = $combinations->first(fn (ProductOptionCombination $combination): bool => $combination->combinations->isEmpty())
            ?? $combinations->first();

        $combinationData = [
            'product_id' => $record->id,
            'image' => null,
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
        ];

        if ($defaultCombination) {
            $defaultCombination->update($combinationData);
            $defaultCombination->combinations()->delete();
        } else {
            $defaultCombination = ProductOptionCombination::query()->create($combinationData);
        }

        ProductOptionCombination::query()

            ->where('product_id', $record->id)
            ->whereKeyNot($defaultCombination->getKey())
            ->get()
            ->each(function (ProductOptionCombination $combination): void {
                $combination->combinations()->delete();
                $combination->delete();
            });
    }

    protected function extraRecordActions(): array
    {
        return [
            Action::make('printSku')
                ->label(__('Print SKU'))
                ->icon(Heroicon::Printer)
                ->color('gray')
                ->url(fn (Product $record): ?string => $record->skuImageUrl())
                ->visible(fn (Product $record): bool => filled($record->sku_image))
                ->openUrlInNewTab(),
        ];
    }
}
