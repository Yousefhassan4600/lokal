<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductOptionCombination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCommerceTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_editor_creates_default_variant_and_can_reopen(): void
    {
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
        Livewire::test(CreateProduct::class)->fillForm(['name' => ['en' => 'Lokal Shirt', 'ar' => 'قميص'], 'slug' => 'lokal-shirt', 'image' => UploadedFile::fake()->image('shirt.jpg'), 'price' => 100, 'price_after_discount' => 100, 'quantity' => 10, 'quantity_level' => 'product', 'is_active' => true, 'is_available' => true, 'sku' => 'SHIRT-1'])->call('create')->assertHasNoFormErrors();
        $product = Product::firstOrFail();
        $this->assertEquals(1, $product->productOptionCombinations()->count());
        $this->get(EditProduct::getUrl(['record' => $product]))->assertOk();
    }

    public function test_admin_order_form_uses_server_prices_and_renders_history(): void
    {
        $this->actingAs(User::factory()->create());
        $this->seed();
        $customer = Customer::create(['full_name' => 'Customer', 'phone' => '01000000000', 'is_active' => true]);
        $product = Product::create(['name' => ['en' => 'Shirt'], 'slug' => 'shirt', 'price' => 100, 'quantity' => 5, 'quantity_level' => 'product', 'is_active' => true, 'is_available' => true]);
        $variant = ProductOptionCombination::create(['product_id' => $product->id, 'price' => 100, 'price_after_discount' => 90, 'quantity' => 5, 'is_active' => true, 'is_available' => true]);
        Livewire::test(CreateOrder::class)->fillForm(['customer_id' => $customer->id, 'payment_method_id' => PaymentMethod::first()->id, 'items' => [['product_option_combination_id' => $variant->id, 'quantity' => 2]], 'is_paid' => false, 'delivery_cost' => 10, 'tax_rate' => 0, 'paid_from_wallet' => 0])->call('create')->assertHasNoFormErrors();
        $order = Order::firstOrFail();
        $this->assertEquals(190, $order->total);
        $this->get(OrderResource::getUrl('edit', ['record' => $order]))->assertOk();
        $this->get(CustomerResource::getUrl('edit', ['record' => $customer]))->assertOk();
    }
}
