<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Base\BaseTable;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\HtmlString;

class ProductsTable extends BaseTable
{
    protected function eagerLoads(): array
    {
        return [
            'productOptions' => fn ($query) => $query,
            'productOptions.option' => fn ($query) => $query,
            'productOptions.option.parent' => fn ($query) => $query,
            'brand',
            'categories',
            'tags',
            'groups',
            'productAdditions.addition',
        ];
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('id')
                ->label(__('#'))
                ->sortable(),

            ImageColumn::make('image')
                ->label(__('Image')),

            TextColumn::make('name')
                ->label(__('Product'))
                ->searchable()
                ->formatStateUsing(function ($state, $record) {
                    $html = __('Product')." : <span class='font-bold' style='color: #d97706;'>".e($state ?? ' ──── ').'</span><br>';

                    if ($record->brand_id && $record->brand) {
                        $html .= __('Brand')." : <span class='font-bold' style='color: #d97706;'>".e($record->brand->name ?? ' ──── ').'</span><br>';
                    }

                    if ($record->categories->isNotEmpty()) {
                        $html .= __('Categories')." : <span class='font-bold' style='color: #d97706;'>".e($record->categories->pluck('name')->implode(', ')).'</span><br>';
                    }

                    if ($record->tags->isNotEmpty()) {
                        $html .= __('Tags')." : <span class='font-bold' style='color: #d97706;'>".e($record->tags->pluck('name')->implode(', ')).'</span><br>';
                    }

                    if ($record->groups->isNotEmpty()) {
                        $html .= __('Groups')." : <span class='font-bold' style='color: #d97706;'>".e($record->groups->pluck('name')->implode(', ')).'</span><br>';
                    }

                    return new HtmlString($html);
                })
                ->html(),

            TextColumn::make('pricing_summary')
                ->label(__('Pricing'))
                ->getStateUsing(function ($record) {
                    $currency = store_currency_label();
                    $html = __('Price').": <span class='font-bold' style='color: #10b981;'>".number_format($record->price, 2).' '.__($currency).'</span><br>';

                    if ($record->discount_type && $record->discount_value > 0) {
                        $discountLabel = $record->discount_type === 'percentage' ? " ({$record->discount_value}%)" : " (-{$record->discount_value} ".__($currency).')';
                        $html .= "<span class='text-xs text-gray-500'>".__('Discount').': '.e($discountLabel).'</span><br>';
                        $html .= "<span class='text-xs text-gray-500'>".__('Price After Discount').': '.number_format($record->price_after_discount, 2).' '.__($currency).'</span>';
                    }

                    return new HtmlString($html);
                })
                ->html(),

            // TextColumn::make('inventory_summary')
            //     ->label(__('Inventory'))
            //     ->getStateUsing(function ($record) {
            //         $html = "";
            //         $quantityLevel = $record->quantity_level === 'options' ? __('Options Level') : __('Product Level');
            //         $html .= "<span class='text-xs text-info-600'>" . e($quantityLevel) . "</span><br>";

            //         if ($record->sku) $html .= __('SKU') . ": <span class='text-gray-600 font-mono text-xs'>" . e($record->sku) . "</span><br>";
            //         if ($record->quantity_level === 'product') {
            //             $html .= __('Quantity') . ": <span class='font-bold'>" . (int)$record->quantity . "</span>";
            //             if ($record->min_quantity > 0) {
            //                 $html .= " | " . __('Min') . ": <span class='text-danger-600'>" . (int)$record->min_quantity . "</span>";
            //             }
            //         } else {
            //             $totalQty = $record->productOptionCombinations->sum('quantity');
            //             $html .= __('Quantity') . ": <span class='font-bold'>" . (int)$totalQty . "</span>";
            //         }

            //         return new \Illuminate\Support\HtmlString($html);
            //     })
            //     ->html(),

            TextColumn::make('additions_summary')
                ->label(__('Additions'))
                ->getStateUsing(function ($record) {
                    if ($record->productAdditions->isEmpty()) {
                        return '────';
                    }
                    $currency = store_currency_label();

                    return new HtmlString(
                        "<div class='space-y-1'>".
                            $record->productAdditions->map(function ($addition) use ($currency) {
                                return "<div><span class='text-gray-400'>•</span> ".e($addition->addition->name ?? '')." (<span class='text-success-600 font-medium'>".number_format($addition->price, 2).' '.__($currency).'</span>)</div>';
                            })->implode('').
                            '</div>'
                    );
                })
                ->html(),

            TextColumn::make('options_summary')
                ->label(__('Options'))
                ->wrap()
                ->getStateUsing(function ($record) {
                    if ($record->productOptions->isEmpty()) {
                        return '────';
                    }

                    return new HtmlString(
                        "<div class='space-y-1'>".
                            $record->productOptions
                                ->filter(fn ($productOption): bool => filled($productOption->option))
                                ->groupBy(fn ($productOption): string => (string) ($productOption->option->parent_id ?: $productOption->option_id))
                                ->map(function ($productOptions) {
                                    $parent = $productOptions->first()?->option?->parent;
                                    $label = $parent?->name ?? __('Options');
                                    $values = $productOptions
                                        ->map(fn ($productOption) => $productOption->option?->name)
                                        ->filter()
                                        ->implode(', ');

                                    return "<div><span class='font-medium text-gray-700'>".e($label).":</span> <span class='text-gray-500'>".e($values).'</span></div>';
                                })
                                ->implode('').
                            '</div>'
                    );
                })
                ->html(),

            TextColumn::make('extra_info')
                ->label(__('Extra Info'))
                ->getStateUsing(function ($record) {
                    $badges = [];
                    if ($record->is_active) {
                        $badges[] = "<span class='text-success-600 text-xs font-bold'>✅ ".__('Is Active').'</span><br>';
                    }
                    if ($record->is_available) {
                        $badges[] = "<span class='text-success-600 text-xs font-bold'>✅ ".__('Is Available').'</span><br>';
                    }
                    if ($record->is_best) {
                        $badges[] = "<span class='text-warning-600 text-xs font-medium'>✅ ".__('Is Best').'</span><br>';
                    }
                    if ($record->is_home_screen) {
                        $badges[] = "<span class='text-gray-600 text-xs font-medium'>✅ ".__('Is Home Screen').'</span><br>';
                    }

                    return new HtmlString("<div class='space-y-0.5'>".implode('', $badges).'</div>');
                })
                ->html(),

            TextColumn::make('created_at')
                ->label(__('Created At'))
                ->dateTime()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    protected function getDefaultSort(): ?string
    {
        return 'sort';
    }

    protected function getDefaultOrder(): ?string
    {
        return 'asc';
    }

    protected function extraRecordActions(): array
    {
        return [
            Action::make('printSku')
                ->hiddenLabel()
                ->tooltip(__('Print SKU'))
                ->icon(Heroicon::Printer)
                ->color('success')
                ->url(fn (Product $record): ?string => $record->skuImageUrl())
                ->visible(fn (Product $record): bool => filled($record->sku_image))
                ->openUrlInNewTab(),
        ];
    }
}
