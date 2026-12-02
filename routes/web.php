<?php

use App\Http\Controllers\Admin\OrderPrintController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\StoreAuthController;
use App\Http\Middleware\EnsureStoreCustomer;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Models\Setting;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;

Route::redirect('/', '/en')->name('home');

Route::get('/{locale}', function (string $locale) {
    app()->setLocale($locale);

    $settings = Setting::query()->where('scope', 'global')->first()?->data ?? [];

    $categories = Category::where('is_active', true)->orderBy('sort')->orderBy('id')->get();
    $roots = $categories->whereNull('parent_id');
    $byParent = $categories->groupBy('parent_id');
    $products = Product::storefrontVisible()
        ->with(['categories:id', 'productOptionCombinations' => fn ($query) => $query->storefrontVisible()
            ->orderBy('id')->with('combinations.productOption.option')])
        ->orderBy('sort')->orderBy('id')
        ->get(['id', 'name', 'image', 'price', 'price_after_discount', 'is_active', 'is_available', 'quantity_level', 'quantity', 'max_num_in_order', 'deleted_at'])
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
            // Every sellable colour/size combination, so the storefront can ask for a size before adding to the bag.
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
                'price' => $sale > 0 ? $sale : $price,
                'was' => $sale > 0 && $sale < $price ? $price : null,
                'colors' => $colors,
                'variants' => $variants,
            ]);
        })->groupBy('category');

    return Inertia::render('Showroom', [
        'locale' => app()->getLocale(),
        'categories' => $roots->map(function ($root) use ($byParent, $products) {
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
        })->values(),
        'currency' => store_currency_label(),
        'cart' => ['count' => CartController::countFor(request())],
        'store' => [
            'name' => $settings['name'] ?? config('app.name', 'Lokal'),
            'transparent_logo' => ! empty($settings['transparent_logo']) ? Storage::disk('public')->url($settings['transparent_logo']) : null,
        ],
    ]);
})->whereIn('locale', ['en', 'ar'])->name('storefront');

// Storefront bag (guest cart kept in the session).
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
Route::patch('/cart/items/{item}', [CheckoutController::class, 'update'])->whereNumber('item')->name('cart.items.update');
Route::post('/cart/coupon', [CheckoutController::class, 'coupon'])->name('cart.coupon');
Route::post('/checkout', [CheckoutController::class, 'place'])->middleware(EnsureStoreCustomer::class.':profile')->name('checkout.place');
Route::get('/{locale}/checkout', [CheckoutController::class, 'page'])->whereIn('locale', ['en', 'ar'])
    ->middleware(EnsureStoreCustomer::class.':profile')->name('checkout');

// Shopper sign in (phone + code), account, addresses and orders.
Route::get('/{locale}/{screen}', [StoreAuthController::class, 'page'])
    ->whereIn('locale', ['en', 'ar'])->whereIn('screen', ['login', 'register', 'verify'])->name('store.auth');
Route::post('/auth/send', [StoreAuthController::class, 'send'])->middleware('throttle:10,1')->name('store.auth.send');
Route::post('/auth/resend', [StoreAuthController::class, 'resend'])->middleware('throttle:6,1')->name('store.auth.resend');
Route::post('/auth/verify', [StoreAuthController::class, 'verify'])->middleware('throttle:10,1')->name('store.auth.verify');
Route::post('/auth/logout', [StoreAuthController::class, 'logout'])->name('store.auth.logout');
Route::middleware(EnsureStoreCustomer::class)->group(function (): void {
    Route::get('/{locale}/account', [AccountController::class, 'page'])->whereIn('locale', ['en', 'ar'])->name('account');
    Route::get('/{locale}/account/orders/{order}', [AccountController::class, 'order'])->whereIn('locale', ['en', 'ar'])->whereNumber('order')->name('account.order');
    Route::put('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->whereNumber('address')->name('account.addresses.update');
    Route::post('/account/addresses/{address}/default', [AccountController::class, 'defaultAddress'])->whereNumber('address')->name('account.addresses.default');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->whereNumber('address')->name('account.addresses.destroy');
});

Route::middleware(['auth', SetAdminLocale::class])->group(function (): void {
    Route::get('/admin/orders/{order}/receipt', [OrderPrintController::class, 'receipt'])->middleware('signed')->name('order.receipt');
    Route::get('/admin/orders/{order}/thermal-receipt', [OrderPrintController::class, 'thermal'])->middleware('signed')->name('order.thermal-receipt');
    Route::get('/admin/orders/{order}/preparation', [OrderPrintController::class, 'preparation'])->name('order.preparation');
    Route::get('/admin/print/bulk-receipts', [OrderPrintController::class, 'bulk'])->name('orders.bulk-receipts');
});
