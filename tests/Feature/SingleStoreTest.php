<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductOptionCombination;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Orders\PlaceOrder;
use App\Services\Orders\RecordPayment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SingleStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_contains_requested_tables_without_tenancy(): void
    {
        foreach (explode(' ', 'users countries cities areas order_status_types payment_methods coupons sliders brands categories options additions tags products product_additions product_categories product_groups product_images product_options product_tags product_option_combinations product_option_combination_ids wallets wallet_transactions stock_transactions payment_transactions coupon_redemptions order_items customer_wishlist cart_item_additions customer_messages order_statuses order_reviews orders cart_items carts addresses customers roles permissions notifications') as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
            $this->assertFalse(Schema::hasColumn($table, 'store_id'), $table);
        }
        $this->assertFalse(Schema::hasTable('stores'));
        foreach (Route::getRoutes() as $route) {
            $this->assertFalse(str_starts_with($route->uri(), 'api/'));
        }
    }

    public function test_storefront_and_admin_authentication(): void
    {
        $this->withoutVite();
        $this->get('/en')->assertOk()->assertSee('app', false);
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
        $inactive = User::factory()->create(['is_active' => false]);
        $this->assertFalse($inactive->canAccessPanel(Filament::getPanel('admin')));
    }

    public function test_all_admin_list_and_create_screens_render(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        $this->withoutVite();
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $this->get($resource::getUrl('index'))->assertOk();
            if (isset($resource::getPages()['create'])) {
                $this->get($resource::getUrl('create'))->assertOk();
            }
        }
    }

    private function fixture(): array
    {
        $customer = Customer::create(['full_name' => 'Lokal Customer', 'email' => 'customer@example.test', 'phone' => '01000000000', 'is_active' => true]);
        $product = Product::create(['name' => ['en' => 'Shirt', 'ar' => 'قميص'], 'slug' => 'shirt', 'price' => 100, 'quantity' => 10, 'quantity_level' => 'product', 'is_active' => true, 'is_available' => true]);
        $variant = ProductOptionCombination::create(['product_id' => $product->id, 'price' => 100, 'price_after_discount' => 100, 'quantity' => 10, 'is_active' => true, 'is_available' => true]);
        $method = PaymentMethod::create(['name' => ['en' => 'Cash'], 'slug' => 'cash', 'is_active' => true]);

        return [$customer, $product, $variant, $method];
    }

    public function test_order_records_stock_coupon_wallet_payment_and_status(): void
    {
        $this->seed();
        [$customer,$product,$variant,$method] = $this->fixture();
        $coupon = Coupon::create(['code' => 'SAVE10', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);
        Wallet::create(['customer_id' => $customer->id, 'balance' => 50]);
        $order = app(PlaceOrder::class)->handle(['customer_id' => $customer->id, 'payment_method_id' => $method->id, 'coupon_id' => $coupon->id, 'items' => [['product_option_combination_id' => $variant->id, 'quantity' => 2]], 'delivery_cost' => 20, 'paid_from_wallet' => 25, 'is_paid' => true]);
        $this->assertEquals(200, $order->sub_total);
        $this->assertEquals(20, $order->coupon_discount);
        $this->assertEquals(200, $order->total);
        $this->assertEquals(8, $product->fresh()->quantity);
        $this->assertEquals(25, $customer->wallet->balance);
        $this->assertEquals(175, PaymentTransaction::first()->amount);
        $this->assertEquals(-2, StockTransaction::first()->quantity_delta);
        $this->assertCount(1, $order->orderStatuses);
        $this->assertDatabaseHas('coupon_redemptions', ['order_id' => $order->id, 'discount_amount' => 20]);
        app(RecordPayment::class)->handle($order);
        $this->assertEquals(1, PaymentTransaction::count());
    }

    public function test_insufficient_stock_rolls_back_order_and_stock_changes(): void
    {
        [$customer,$product,$variant,$method] = $this->fixture();
        try {
            app(PlaceOrder::class)->handle(['customer_id' => $customer->id, 'payment_method_id' => $method->id, 'items' => [['product_option_combination_id' => $variant->id, 'quantity' => 11]]]);
            $this->fail('Expected stock validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
        $this->assertEquals(0, Order::count());
        $this->assertEquals(0, StockTransaction::count());
        $this->assertEquals(10, $product->fresh()->quantity);
    }

    public function test_insufficient_wallet_rolls_back_entire_order(): void
    {
        [$customer,$product,$variant,$method] = $this->fixture();
        try {
            app(PlaceOrder::class)->handle(['customer_id' => $customer->id, 'payment_method_id' => $method->id, 'items' => [['product_option_combination_id' => $variant->id, 'quantity' => 1]], 'paid_from_wallet' => 25]);
            $this->fail('Expected wallet validation.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('paid_from_wallet', $exception->errors());
        }
        $this->assertEquals(0, Order::count());
        $this->assertEquals(10, $product->fresh()->quantity);
    }
}
