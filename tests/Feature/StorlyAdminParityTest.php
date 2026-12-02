<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\{User, Customer, WalletTransaction};
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
class StorlyAdminParityTest extends TestCase
{
 use RefreshDatabase;
 public function test_customer_view_contains_source_wallet_screen_and_handles_transactions(): void {
  $this->seed(RolesAndPermissionsSeeder::class);
  $this->actingAs(User::where('email','admin@gmail.com')->firstOrFail());
  $customer=Customer::factory()->create();
  $this->get(CustomerResource::getUrl('view',['record'=>$customer]))->assertOk()->assertSee(__('Wallet Balance'));
  Livewire::test(ViewCustomer::class,['record'=>$customer->id])->callAction('deposit',data:['amount'=>100,'description'=>'Deposit test'])->assertHasNoActionErrors()->assertNotified();
  $this->assertEquals(100,$customer->fresh()->wallet->balance);
  Livewire::test(ViewCustomer::class,['record'=>$customer->id])->callAction('withdraw',data:['amount'=>30,'description'=>'Withdrawal test'])->assertHasNoActionErrors()->assertNotified();
  $this->assertEquals(70,$customer->fresh()->wallet->balance);
  $this->assertEquals(2,WalletTransaction::count());
  Livewire::test(ViewCustomer::class,['record'=>$customer->id])->callAction('withdraw',data:['amount'=>1000])->assertNotified();
  $this->assertEquals(70,$customer->fresh()->wallet->balance);
  $this->assertEquals(2,WalletTransaction::count());
  Livewire::test(ViewCustomer::class,['record'=>$customer->id])->callAction('deposit',data:['amount'=>-10])->assertHasActionErrors(['amount'=>'min']);
  $this->assertEquals(70,$customer->fresh()->wallet->balance);
 }
 public function test_wallet_resources_are_removed_and_customer_relation_managers_are_copied(): void {
  foreach (\Filament\Facades\Filament::getPanel('admin')->getResources() as $resource) { $this->assertFalse(str_contains($resource,'\\Wallets\\')||str_contains($resource,'\\WalletTransactions\\')); }
  foreach (['Addresses','Orders','Wishlist','UsedCoupons','WalletTransactions'] as $name) { $this->assertTrue(class_exists('App\\Filament\\Resources\\Customers\\RelationManagers\\'.$name.'RelationManager')); }
 }
 public function test_source_order_view_stock_controls_and_receipts_render(): void {
  $this->seed(\Database\Seeders\DatabaseSeeder::class);
  $this->actingAs(User::where('email','admin@gmail.com')->firstOrFail());
  $customer=Customer::factory()->create();
  $product=\App\Models\Product::create(['name'=>['en'=>'Source shirt','ar'=>'قميص'],'slug'=>'source-shirt','price'=>100,'quantity'=>10,'quantity_level'=>'product','is_active'=>true,'is_available'=>true]);
  $variant=\App\Models\ProductOptionCombination::create(['product_id'=>$product->id,'price'=>100,'price_after_discount'=>100,'quantity'=>10,'is_active'=>true,'is_available'=>true]);
  $order=app(\App\Services\Orders\PlaceOrder::class)->handle(['customer_id'=>$customer->id,'payment_method_id'=>\App\Models\PaymentMethod::first()->id,'items'=>[['product_option_combination_id'=>$variant->id,'quantity'=>2]]]);
  $this->get(\App\Filament\Resources\Orders\OrderResource::getUrl('view',['record'=>$order]))->assertOk()->assertSee($order->invoice_number);
  $this->get($order->invoiceUrl())->assertOk()->assertSee($order->invoice_number);
  $this->get($order->thermalReceiptUrl())->assertOk()->assertSee($order->invoice_number);
  $this->get(route('orders.bulk-receipts',['orders'=>$order->id]))->assertOk()->assertSee($order->invoice_number);
  $component=Livewire::test(\App\Filament\Resources\Orders\Pages\ViewOrder::class,['record'=>$order->id]);
  $component->call('updateItemQuantity',$order->orderItems->first()->id,3);
  $this->assertEquals(7,$product->fresh()->quantity);
  $this->assertEquals(300,$order->fresh()->total);
  $component->call('updateOrderStatus',\App\Models\OrderStatusType::where('slug','reviewed')->firstOrFail()->id);
  $this->assertSame('reviewed',$order->fresh()->status->orderStatusType->slug);
 }
 public function test_source_return_actions_preserve_single_store_stock_and_history(): void {
  $this->seed(\Database\Seeders\DatabaseSeeder::class);
  $actor=User::where('email','admin@gmail.com')->firstOrFail();$this->actingAs($actor);
  \App\Models\Setting::current()->update(['data'=>['has_return_policy'=>true,'return_days'=>14,'has_replacement_policy'=>true,'replace_days'=>7]]);
  $customer=Customer::factory()->create();
  $product=\App\Models\Product::create(['name'=>['en'=>'Return shirt'],'slug'=>'return-shirt','price'=>100,'quantity'=>10,'quantity_level'=>'product','is_active'=>true,'is_available'=>true]);
  $variant=\App\Models\ProductOptionCombination::create(['product_id'=>$product->id,'price'=>100,'price_after_discount'=>100,'quantity'=>10,'is_active'=>true,'is_available'=>true]);
  $order=app(\App\Services\Orders\PlaceOrder::class)->handle(['customer_id'=>$customer->id,'payment_method_id'=>\App\Models\PaymentMethod::first()->id,'items'=>[['product_option_combination_id'=>$variant->id,'quantity'=>2]]]);
  app(\App\Actions\Orders\OrderStatusManager::class)->transition($order,\App\Enums\OrderStatusTypes::delivered,$actor,true);
  $return=app(\App\Actions\Orders\CreateReturnOrderAction::class)->handle($order,\App\Enums\OrderKind::return,[['order_item_id'=>$order->orderItems->first()->id,'quantity'=>1]],'Return test',$actor);
  $this->assertEquals($order->id,$return->parent_order_id);
  app(\App\Actions\Orders\OrderStatusManager::class)->transition($return,\App\Enums\OrderStatusTypes::returned,$actor,true);
  $this->assertEquals(9,$product->fresh()->quantity);
  $this->assertSame('returned',$return->fresh()->status->orderStatusType->slug);
 }
}
