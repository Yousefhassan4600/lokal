<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_displays_the_storefront_without_settings(): void
    {
        $this->get('/')->assertRedirect('/en');
        $this->get('/en')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Showroom')->where('store.name', config('app.name'))->where('store.transparent_logo', null));
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_home_uses_the_settings_name_and_public_logo(): void
    {
        Setting::create(['data' => ['name' => 'Our Little Shop', 'logo' => 'settings/logo.png', 'transparent_logo' => 'settings/transparent.png', 'email' => 'private@example.test']]);
        $this->get('/en')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Showroom')
            ->where('store.name', 'Our Little Shop')
            ->where('store.transparent_logo', Storage::disk('public')->url('settings/transparent.png'))
            ->missing('store.email'));
    }

    public function test_sections_use_active_roots_localized_names_and_descendant_products(): void
    {
        $women = Category::create(['name' => ['en' => 'Women', 'ar' => 'نساء']]);
        $shoes = Category::create(['parent_id' => $women->id, 'slug' => 'shoes']);
        Category::create(['name' => ['ar' => 'رجال']]);
        Category::create(['is_active' => false]);
        $product = Product::create(['name' => ['ar' => 'حذاء'], 'is_active' => true]);
        $product->categories()->attach($shoes);

        $this->withSession(['locale' => 'ar'])->get('/en')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')->where('categories.0.name', 'Women'));
        $this->get('/ar')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('categories', 2)->where('categories.0.name', 'نساء')
            ->where('categories.0.products.0.section', 'shoes')
            ->where('categories.0.products.0.name', 'حذاء')
            ->has('categories.1.products', 0));
    }
}
