<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Category;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionCombination;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('')
                    ->label(__('Product Images'))
                    ->components([
                        FileUpload::make('image')
                            ->label(__('Main Image'))
                            ->image()
                            ->disk('public')->visibility('public')
                            ->columnSpan(1)
                            ->directory('products/main-images')
                            ->required(),

                        FileUpload::make('images')
                            ->label(__('Additional Images'))
                            ->image()
                            ->disk('public')->visibility('public')
                            ->columnSpan(3)
                            ->directory('products/additional-images')
                            ->multiple()
                            ->panelLayout('grid')
                            ->reorderable(true),

                        // 3D shop racks (tops & pants): the garment on its own hanger, hook top centred at the top edge.
                        FileUpload::make('front_image')
                            ->label(__('Rack photo — front'))
                            ->helperText(__('Transparent PNG, 1024×1024, on its hanger, facing the camera.'))
                            ->image()
                            ->disk('public')->visibility('public')
                            ->directory('products/rack-front')
                            ->columnSpan(2),

                        FileUpload::make('side_image')
                            ->label(__('Rack photo — side'))
                            ->helperText(__('Same garment and hanger turned 90°, side profile to the camera.'))
                            ->image()
                            ->disk('public')->visibility('public')
                            ->directory('products/rack-side')
                            ->columnSpan(2),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                Section::make('')
                    ->label(__('Product Information'))
                    ->components([
                        TextInput::make('name.ar')
                            ->label(__('Name (ar)'))
                            ->required(),

                        TextInput::make('name.en')
                            ->label(__('Name (en)'))
                            ->afterStateUpdated(fn (callable $set, $state, $operation) => $set('slug', Str::slug($state)))
                            ->required(),

                        Hidden::make('slug')
                            ->label(__('Slug'))
                            ->dehydrated(true)
                            ->default('product')
                            ->required(),

                        Textarea::make('description.ar')
                            ->label(__('Description (ar)'))
                            ->rows(4),

                        Textarea::make('description.en')
                            ->label(__('Description (en)'))
                            ->rows(4),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('')
                    ->label(__('Product Exsistance'))
                    ->components([
                        Select::make('brand_id')
                            ->label(__('Brand'))
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name.ar')
                                    ->label(__('Name (ar)'))
                                    ->columnSpanFull()
                                    ->required(),

                                TextInput::make('name.en')
                                    ->label(__('Name (en)'))
                                    ->columnSpanFull()
                                    ->afterStateUpdated(fn (callable $set, $state, $operation) => $set('slug', Str::slug($state)))
                                    ->required(),

                                Hidden::make('slug')
                                    ->label(__('Slug'))
                                    ->dehydrated(true)
                                    ->required(),

                                FileUpload::make('image')
                                    ->label(__('Image'))
                                    ->image()
                                    ->disk('public')->visibility('public')
                                    ->columnSpanFull()
                                    ->directory('brands'),

                                Grid::make(2)->schema([
                                    Toggle::make('is_active')
                                        ->label(__('Is Active'))
                                        ->default(true),
                                    Toggle::make('is_best')
                                        ->label(__('Is Best'))
                                        ->default(false),
                                ])->columnSpan(2),
                            ]),

                        Select::make('categories')
                            ->label(__('Categories'))
                            ->relationship(
                                name: 'categories',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query): Builder => $query
                                    ->with('parent')

                                    ->orderBy('sort')
                                    ->orderBy('id'),
                            )
                            ->getOptionLabelFromRecordUsing(fn (Category $record): string => trim($record->name.' - '.($record->parent?->name ?? ''), ' -'))
                            ->multiple()
                            ->searchable()
                            ->preload(),

                        Select::make('tags')
                            ->label(__('Tags'))
                            ->relationship('tags', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()

                            ->createOptionForm([
                                TextInput::make('name.ar')
                                    ->label(__('Name (ar)'))
                                    ->required(),

                                TextInput::make('name.en')
                                    ->label(__('Name (en)'))
                                    ->required()
                                    ->afterStateUpdated(fn (callable $set, $state, $operation) => $set('slug', Str::slug($state)))
                                    ->required(),

                                ColorPicker::make('text_color')
                                    ->label(__('Text Color'))
                                    ->columnSpan(1),

                                ColorPicker::make('background_color')
                                    ->label(__('Background Color'))
                                    ->columnSpan(1),

                                Toggle::make('is_active')
                                    ->label(__('Is Active'))
                                    ->default(true),

                                Hidden::make('slug')
                                    ->dehydrated(true)
                                    ->required(),
                            ]),

                        // Multi-select for groups
                        Select::make('groups')
                            ->label(__('Groups'))
                            ->relationship('groups', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()

                            ->createOptionForm([
                                TextInput::make('name.ar')
                                    ->label(__('Name (ar)'))
                                    ->columnSpanFull()
                                    ->required(),

                                TextInput::make('name.en')
                                    ->label(__('Name (en)'))
                                    ->columnSpanFull()
                                    ->afterStateUpdated(fn (callable $set, $state, $operation) => $set('key', Str::slug($state)))
                                    ->required(),

                                Hidden::make('key')
                                    ->dehydrated(true)
                                    ->required(),

                                Hidden::make('type')
                                    ->default('products')
                                    ->dehydrated(true)
                                    ->required(),

                                Grid::make(2)->schema([
                                    Toggle::make('is_active')
                                        ->label(__('Is Active'))
                                        ->default(true),
                                    Toggle::make('is_home_screen')
                                        ->label(__('Is Home Screen'))
                                        ->default(false),
                                ])->columnSpan(2),
                            ]),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                Section::make('')
                    ->label(__('Pricing & Stock'))
                    ->components([
                        Section::make('')
                            ->label(__(''))
                            ->components([
                                TextInput::make('price')
                                    ->label(__('Price'))
                                    ->numeric()
                                    ->default(0)
                                    ->suffix(' '.store_currency_label())
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (callable $get, callable $set) {
                                        $price = (float) $get('price');
                                        $discountType = $get('discount_type');
                                        $discountValue = (float) $get('discount_value');

                                        if ($discountType === 'percentage') {
                                            $afterDiscount = $price - ($price * $discountValue / 100);
                                        } elseif ($discountType === 'fixed') {
                                            $afterDiscount = $price - $discountValue;
                                        } else {
                                            $afterDiscount = $price;
                                        }

                                        $set('price_after_discount', round($afterDiscount, 2));
                                    }),

                                Select::make('discount_type')
                                    ->label(__('Discount Type'))
                                    ->live(onBlur: true)
                                    ->reactive()
                                    ->options([
                                        'percentage' => __('Percentage'),
                                        'fixed' => __('Fixed Amount'),
                                    ])
                                    ->afterStateUpdated(function (callable $get, callable $set) {
                                        $price = (float) $get('price');
                                        $discountType = $get('discount_type');
                                        $discountValue = (float) $get('discount_value');

                                        if ($discountType === 'percentage') {
                                            $afterDiscount = $price - ($price * $discountValue / 100);
                                        } elseif ($discountType === 'fixed') {
                                            $afterDiscount = $price - $discountValue;
                                        } else {
                                            $afterDiscount = $price;
                                        }

                                        $set('price_after_discount', round($afterDiscount, 2));
                                    }),

                                TextInput::make('discount_value')
                                    ->label(__('Discount Value'))
                                    ->default(0)
                                    ->visible(fn ($get) => $get('discount_type') !== null)
                                    ->suffix(function ($get) {
                                        switch ($get('discount_type')) {
                                            case 'percentage':
                                                return ' %';
                                            case 'fixed':
                                                return ' '.store_currency_label();
                                            default:
                                                return '';
                                        }
                                    })
                                    ->numeric()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (callable $get, callable $set) {
                                        $price = (float) $get('price');
                                        $discountType = $get('discount_type');
                                        $discountValue = (float) $get('discount_value');

                                        if ($discountType === 'percentage') {
                                            $afterDiscount = $price - ($price * $discountValue / 100);
                                        } elseif ($discountType === 'fixed') {
                                            $afterDiscount = $price - $discountValue;
                                        } else {
                                            $afterDiscount = $price;
                                        }

                                        $set('price_after_discount', round($afterDiscount, 2));
                                    }),

                                TextInput::make('price_after_discount')
                                    ->label(__('Price After Discount'))
                                    ->disabled()
                                    ->dehydrated()
                                    ->numeric()
                                    ->suffix(' '.store_currency_label()),
                            ])->columns(4)
                            ->columnSpanFull(),

                        Section::make('')
                            ->label(__(''))
                            ->components([
                                Select::make('quantity_level')
                                    ->label(__('Does the product have options'))
                                    ->required()
                                    ->options([
                                        'product' => __('No'),
                                        'options' => __('Yes'),
                                    ])
                                    ->reactive()
                                    ->live()
                                    ->default('product'),

                                TextInput::make('cost_price')
                                    ->label(__('Cost Price'))
                                    ->default(0)
                                    ->numeric(),

                                TextInput::make('quantity')
                                    ->label(__('Quantity'))
                                    ->default(0)
                                    ->numeric()
                                    ->reactive()
                                    ->live()
                                    ->visible(fn ($get) => $get('quantity_level') === 'product'),

                                TextInput::make('min_quantity')
                                    ->label(__('Minimum Quantity'))
                                    ->default(0)
                                    ->numeric()
                                    ->reactive()
                                    ->live()
                                    ->visible(fn ($get) => $get('quantity_level') === 'product'),

                            ])->columns(4)
                            ->columnSpanFull(),

                        Section::make('')
                            ->label(__(''))
                            ->components([
                                TextInput::make('max_num_in_order')
                                    ->label(__('Maximum Order Quantity'))
                                    ->numeric(),

                                TextInput::make('sku')
                                    ->label(__('SKU'))
                                    ->unique(
                                        table: Product::class,
                                        column: 'sku',
                                        ignoreRecord: true,

                                    ),

                            ])->columns(4)
                            ->columnSpanFull(),

                    ])
                    ->columns(4)
                    ->columnSpanFull(),

                Section::make(__('Options'))
                    ->visible(fn ($get): bool => $get('quantity_level') === 'options')
                    ->headerActions([
                        Action::make('apply_pricing')
                            ->label(__('Apply Pricing'))
                            ->action(function (callable $get, callable $set) {
                                $price = $get('price');
                                $discountType = $get('discount_type');
                                $discountValue = $get('discount_value');
                                $priceAfterDiscount = self::calculateAfterDiscount($price, $discountType, $discountValue);
                                $costPrice = $get('cost_price');

                                $variants = $get('variants_data') ?? [];
                                foreach ($variants as &$variant) {
                                    $variant['price'] = $price;
                                    $variant['discount_type'] = $discountType;
                                    $variant['discount_value'] = $discountValue;
                                    $variant['price_after_discount'] = $priceAfterDiscount;
                                    $variant['cost_price'] = $costPrice;
                                }
                                $set('variants_data', $variants);
                            }),
                    ])
                    ->components([

                        Placeholder::make('options_summary')
                            ->label(__('Defined Options Summary'))
                            ->content(function (callable $get) {
                                $optionsData = $get('options_data') ?? [];
                                if (empty($optionsData)) {
                                    return __('No options defined');
                                }

                                $summary = [];
                                foreach ($optionsData as $item) {
                                    if (empty($item['option_id'])) {
                                        continue;
                                    }
                                    $storeId = null;
                                    $option = self::optionQuery($storeId)->find($item['option_id']);
                                    if (! $option) {
                                        continue;
                                    }

                                    $values = self::optionQuery($storeId)
                                        ->whereIn('id', $item['values'] ?? [])
                                        ->pluck('name')
                                        ->implode(' - ');

                                    $summary[] = "<strong>{$option->name} : </strong> ".($values ?: '────');
                                }

                                return new HtmlString("<div class='space-y-1'>".implode('<br>', $summary).'</div>');
                            }),

                        Actions::make([
                            Action::make('manage_options')
                                ->label(__('Manage Options'))
                                ->icon('heroicon-m-cog-6-tooth')
                                ->modalHeading(__('Manage Product Options'))
                                ->modalWidth('4xl')
                                ->form([
                                    Repeater::make('modal_options_data')
                                        ->label(__('Defined Options'))
                                        ->schema([
                                            Select::make('option_id')
                                                ->label(__('Option'))
                                                ->options(function (callable $get) {
                                                    $currentId = $get('option_id');
                                                    $repeaterItems = $get('../../modal_options_data') ?? [];
                                                    $usedIds = collect($repeaterItems)->pluck('option_id')->filter();

                                                    return self::optionQuery(null)
                                                        ->whereNull('parent_id')
                                                        ->where(function ($q) use ($usedIds, $currentId) {
                                                            $q->whereNotIn('id', $usedIds);
                                                            if ($currentId) {
                                                                $q->orWhere('id', $currentId);
                                                            }
                                                        })
                                                        ->pluck('name', 'id');
                                                })
                                                ->required()
                                                ->reactive()
                                                ->live()
                                                ->afterStateUpdated(function ($state, callable $set) {
                                                    $set('values', []);
                                                }),

                                            CheckboxList::make('values')
                                                ->label(__('Values'))
                                                ->options(function (callable $get) {
                                                    $optionId = $get('option_id');
                                                    if (! $optionId) {
                                                        return [];
                                                    }

                                                    return self::optionQuery(null)
                                                        ->where('parent_id', $optionId)
                                                        ->pluck('name', 'id');
                                                })
                                                ->required()
                                                ->reactive()
                                                ->live()
                                                ->columns(4)
                                                ->bulkToggleable(),
                                        ])
                                        ->columnSpanFull()
                                        ->addActionLabel(__('Add Option'))
                                        ->reorderable(false)
                                        ->defaultItems(0),
                                ])
                                ->fillForm(fn (callable $get) => [
                                    'modal_options_data' => $get('options_data') ?? [],
                                ])
                                ->action(function (array $data, callable $set, callable $get) {
                                    $set('options_data', $data['modal_options_data']);
                                    self::generateVariants($get, $set);
                                }),
                        ]),

                        Repeater::make('options_data')
                            ->label(__('Defined Options'))
                            ->extraAttributes(['style' => 'display: none'])
                            ->afterStateHydrated(function (Repeater $component, $record) {
                                if (! $record) {
                                    $record = $component->getLivewire()?->getRecord();
                                }
                                if (! $record || ! ($record instanceof Product)) {
                                    return;
                                }

                                $productOptions = ProductOption::query()

                                    ->where('product_id', $record->id)
                                    ->with([
                                        'option' => fn ($query) => self::optionQuery(null, $query),
                                        'option.parent' => fn ($query) => self::optionQuery(null, $query),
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
                                $component->state(array_values($groupedOptions));
                            }),

                        Repeater::make('variants_data')
                            ->label(__('Variants'))
                            ->schema([
                                FileUpload::make('image')
                                    ->label(__('Image'))
                                    ->image()
                                    ->disk('public')->visibility('public')
                                    ->directory('products/variants')
                                    ->columnSpan(2),

                                TextInput::make('name')
                                    ->label(__('Variant'))
                                    ->disabled()
                                    ->dehydrated(true)
                                    ->columnSpan(2),

                                TextInput::make('price')
                                    ->label(__('Price'))
                                    ->numeric()
                                    ->required()
                                    ->default(0)
                                    ->columnSpan(2)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (callable $get, callable $set) {
                                        $set('price_after_discount', self::calculateAfterDiscount($get('price'), $get('discount_type'), $get('discount_value')));
                                    }),

                                Select::make('discount_type')
                                    ->label(__('Discount Type'))
                                    ->reactive()
                                    ->live(onBlur: true)
                                    ->options([
                                        'percentage' => __('Percentage'),
                                        'fixed' => __('Fixed Amount'),
                                    ])
                                    ->columnSpan(2)
                                    ->afterStateUpdated(function (callable $get, callable $set) {
                                        $set('price_after_discount', self::calculateAfterDiscount($get('price'), $get('discount_type'), $get('discount_value')));
                                    }),

                                TextInput::make('discount_value')
                                    ->label(__('Discount Value'))
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->visible(fn ($get) => $get('discount_type') !== null)
                                    ->suffix(function ($get) {
                                        switch ($get('discount_type')) {
                                            case 'percentage':
                                                return ' %';
                                            case 'fixed':
                                                return ' '.store_currency_label();
                                            default:
                                                return '';
                                        }
                                    })
                                    ->numeric()
                                    ->columnSpan(2)
                                    ->afterStateUpdated(function (callable $get, callable $set) {
                                        $set('price_after_discount', self::calculateAfterDiscount($get('price'), $get('discount_type'), $get('discount_value')));
                                    }),

                                TextInput::make('price_after_discount')
                                    ->label(__('Price After Discount'))
                                    ->disabled()
                                    ->dehydrated()
                                    ->numeric()
                                    ->columnSpan(2),

                                TextInput::make('cost_price')
                                    ->label(__('Cost Price'))
                                    ->default(0)
                                    ->visible(fn ($get) => $get('../../quantity_level') === 'options')
                                    ->numeric()
                                    ->columnSpan(3),

                                TextInput::make('quantity')
                                    ->label(__('Quantity'))
                                    ->default(0)
                                    ->visible(fn ($get) => $get('../../quantity_level') === 'options')
                                    ->numeric()
                                    ->columnSpan(3),

                                TextInput::make('min_quantity')
                                    ->label(__('Minimum Quantity'))
                                    ->default(0)
                                    ->numeric()
                                    ->columnSpan(3)
                                    ->visible(fn ($get) => $get('../../quantity_level') === 'options'),

                                Toggle::make('is_active')
                                    ->label(__('Is Active'))
                                    ->default(true)
                                    ->dehydrated()
                                    ->columnSpan(6),

                                Toggle::make('is_available')
                                    ->label(__('Is Available'))
                                    ->default(true)
                                    ->dehydrated()
                                    ->columnSpan(6),

                                // TextInput::make('sku')
                                //     ->label(__('SKU'))
                                //     ->visible(fn($get) => $get('../../quantity_level') === 'options')
                                //     ->columnSpan(3),

                                Hidden::make('signatures')
                                    ->dehydrated(true),
                            ])
                            ->columns(12)
                            ->columnSpanFull()
                            ->defaultItems(0)
                            ->afterStateHydrated(function (Repeater $component, $record) {
                                if (! $record || ! ($record instanceof Product)) {
                                    return;
                                }

                                $combinations = ProductOptionCombination::query()

                                    ->where('product_id', $record->id)
                                    ->with([
                                        'combinations' => fn ($query) => $query,
                                        'combinations.productOption' => fn ($query) => $query,
                                        'combinations.productOption.option' => fn ($query) => self::optionQuery(null, $query),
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
                                        'price_after_discount' => self::calculateAfterDiscount($combo->price, $combo->discount_type, $combo->discount_value),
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
                                $component->state($variantsData);
                            })
                            ->addable(false) // Generated automatically
                            ->deletable(false) // Generated automatically
                            ->reorderable(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('Additions'))
                    ->components([
                        Repeater::make('productAdditions')
                            ->label(__('Additions'))
                            ->relationship('productAdditions')
                            ->defaultItems(0)
                            ->schema([
                                Select::make('addition_id')
                                    ->label(__('Addition'))
                                    ->relationship('addition', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),
                                TextInput::make('price')
                                    ->label(__('Price'))
                                    ->numeric()
                                    ->suffix(' '.store_currency_label())
                                    ->required(),
                            ])->columnSpanFull()->columns(2),
                    ])
                    ->columnSpanFull(),

                Section::make('')
                    ->label(__('Product Extra Information'))
                    ->components([
                        Toggle::make('is_active')
                            ->label(__('Is Active'))
                            ->default(true),

                        Toggle::make('is_available')
                            ->label(__('Is Available'))
                            ->default(true),

                        Toggle::make('is_best')
                            ->label(__('Is Best'))
                            ->default(false),

                        Toggle::make('is_home_screen')
                            ->label(__('Is Home Screen'))
                            ->default(false),

                    ])
                    ->columns(4)
                    ->columnSpanFull(),

            ])->columns(4);
    }

    public static function generateVariants(callable $get, callable $set, $overrideOptionsData = null)
    {
        $optionsData = $overrideOptionsData ?? $get('options_data') ?? [];
        $validOptions = [];
        // Flatten options: [ OptionName => [ValueID => ValueName] ]
        foreach ($optionsData as $optionItem) {
            if (! empty($optionItem['option_id']) && ! empty($optionItem['values'])) {
                $storeId = null;
                $optionName = self::optionQuery($storeId)->find($optionItem['option_id'])?->name;
                $values = self::optionQuery($storeId)
                    ->whereIn('id', $optionItem['values'])
                    ->pluck('name', 'id')
                    ->toArray();
                if ($optionName && ! empty($values)) {
                    $validOptions[$optionName] = $values;
                }
            }
        }

        if (empty($validOptions)) {
            $set('variants_data', []);

            return;
        }

        // Generate Cartesian Product
        $combinations = [[]];
        foreach ($validOptions as $optionName => $values) {
            $newCombinations = [];
            foreach ($combinations as $combination) {
                foreach ($values as $valueId => $valueName) {
                    $newCombinations[] = array_merge($combination, [
                        'names' => array_merge($combination['names'] ?? [], [$valueName]),
                        'ids' => array_merge($combination['ids'] ?? [], [$valueId]),
                    ]);
                }
            }
            $combinations = $newCombinations;
        }

        // Prepare Variants Data preserving existing data
        $existingVariants = $get('variants_data') ?? [];
        $existingVariantsMap = [];
        foreach ($existingVariants as $variant) {
            if (isset($variant['signatures'])) {
                // signatures is JSON string or array
                $sig = is_array($variant['signatures']) ? implode('-', $variant['signatures']) : $variant['signatures'];
                $existingVariantsMap[$sig] = $variant;
            }
        }

        $newVariantsData = [];
        foreach ($combinations as $combination) {
            $signature = implode('-', $combination['ids']);
            $name = implode(' - ', $combination['names']);

            if (isset($existingVariantsMap[$signature])) {
                // Keep existing data but ensure name is updated just in case
                $variantData = $existingVariantsMap[$signature];
                $variantData['name'] = $name;
                $newVariantsData[] = $variantData;
            } else {
                $newVariantsData[] = [
                    'name' => $name,
                    'price' => $get('price'), // Default to product price
                    'price_after_discount' => self::calculateAfterDiscount($get('price'), $get('discount_type'), $get('discount_value')),
                    'discount_type' => $get('discount_type'),
                    'discount_value' => $get('discount_value'),
                    'stock' => 0,
                    'sku' => $get('sku').'-'.$signature, // Default SKU
                    'is_active' => true,
                    'is_available' => true,
                    'signatures' => $combination['ids'], // Helper to identify this variant
                ];
            }
        }

        if ($get('variants_data') !== null) {
            $set('variants_data', $newVariantsData);
        }
    }

    private static function calculateAfterDiscount($price, $type, $value)
    {
        $price = (float) $price;
        $value = (float) $value;

        if ($type === 'percentage') {
            return round($price - ($price * $value / 100), 2);
        } elseif ($type === 'fixed') {
            return round($price - $value, 2);
        }

        return round($price, 2);
    }

    private static function optionQuery(?int $unused = null, mixed $query = null): mixed
    {
        return $query ?? Option::query();
    }
}
