<?php

namespace Tests\Feature;

use App\Filament\Resources\Additions\AdditionResource;
use App\Filament\Resources\Brands\BrandResource;
use App\Filament\Resources\Carts\CartResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Groups\GroupResource;
use App\Filament\Resources\Options\OptionResource;
use App\Filament\Resources\PaymentTransactions\PaymentTransactionResource;
use App\Filament\Resources\Sliders\SliderResource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_uses_storly_groups_and_order_in_both_languages(): void
    {
        $expected = ['Access Management', 'Customers', 'Carts', 'Orders', 'Catalog', 'Products', 'Settings'];
        foreach (['en', 'ar'] as $locale) {
            app()->setLocale($locale);
            $groups = Filament::getPanel('admin')->getNavigationGroups();
            $this->assertEqualsCanonicalizing(array_map(fn ($label) => __($label), $expected), array_map(fn ($group) => $group->getLabel(), $groups));
            foreach ($groups as $group) {
                $this->assertNotNull($group->getIcon());
            }
            foreach (Filament::getPanel('admin')->getResources() as $resource) {
                if (! $resource::getCluster()) {
                    $this->assertContains($resource::getNavigationGroup(), array_map(fn ($label) => __($label), $expected));
                }
            }
            $this->assertSame(__('Products'), AdditionResource::getNavigationGroup());
            $this->assertSame(__('Products'), OptionResource::getNavigationGroup());
            $this->assertSame(__('Carts'), CouponResource::getNavigationGroup());
            $this->assertSame(__('Carts'), CartResource::getNavigationGroup());
            $this->assertSame(__('Orders'), PaymentTransactionResource::getNavigationGroup());
            $this->assertSame(__('Settings'), SliderResource::getNavigationGroup());
            $this->assertSame(1, BrandResource::getNavigationSort());
            $this->assertSame(2, CategoryResource::getNavigationSort());
            $this->assertSame(3, GroupResource::getNavigationSort());
        }
    }

    public function test_grouped_navigation_renders_in_admin(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertOk()->assertSee(__('Products'))->assertSee(__('Carts'))->assertSee(__('Settings'));
    }
}
