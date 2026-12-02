<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Customer;
use App\Models\OrderStatusType;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_has_all_permissions_and_seed_is_repeatable(): void
    {
        Permission::create(['name' => 'Custom:Existing', 'guard_name' => 'web']);
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $this->assertTrue(Hash::check('123456', $admin->password));
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertEquals(Permission::where('guard_name', 'web')->count(), $admin->getAllPermissions()->count());
        $this->assertTrue($admin->hasPermissionTo('ViewAny:Product'));
        $this->assertTrue($admin->hasPermissionTo('Custom:Existing'));
        $this->assertTrue($admin->can('future-admin-ability'));
        $hash = $admin->password;
        $count = Permission::count();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->assertEquals(1, User::where('email', 'admin@gmail.com')->count());
        $this->assertEquals(1, Role::where('name', 'admin')->count());
        $this->assertEquals($count, Permission::count());
        $this->assertSame($hash, $admin->fresh()->password);
    }

    public function test_demo_reuses_supported_storly_data_without_deleting_existing_records(): void
    {
        $product = Product::create(['name' => ['en' => 'Existing product'], 'slug' => 'existing-product']);
        $country = Country::create(['code' => 'US', 'name' => ['en' => 'United States']]);
        $this->seed(DemoDataSeeder::class);
        $this->assertDatabaseHas('countries', ['code' => 'EG', 'dial' => '+20']);
        $this->assertDatabaseHas('customers', ['email' => 'mavi_customer@gmail.com']);
        $this->assertDatabaseHas('payment_methods', ['slug' => 'instapay', 'require_confirmation' => true]);
        $this->assertDatabaseHas('order_status_types', ['slug' => 'reviewed', 'sort' => 2]);
        $this->assertEquals(5, PaymentMethod::count());
        $this->assertEquals(14, OrderStatusType::count());
        $this->assertEquals(1, Product::count());
        $this->assertTrue($product->fresh()->exists);
        $this->assertTrue($country->fresh()->exists);
        $customer = Customer::where('email', 'mavi_customer@gmail.com')->firstOrFail();
        $this->assertTrue(Hash::check('123456', $customer->password));
        $customer->update(['full_name' => 'Edited customer']);
        $method = PaymentMethod::where('slug', 'instapay')->firstOrFail();
        $method->update(['is_active' => false]);
        $this->seed(DemoDataSeeder::class);
        $this->assertEquals(1, Customer::count());
        $this->assertEquals(5, PaymentMethod::count());
        $this->assertEquals(14, OrderStatusType::count());
        $this->assertEquals('Edited customer', $customer->fresh()->full_name);
        $this->assertFalse((bool) $method->fresh()->is_active);
        $this->assertFalse(Schema::hasTable('stores'));
        $this->assertEquals(1,Setting::count());
    }
}
