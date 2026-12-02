<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone');
            $table->string('otp_code', 4)->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_failed_attempts')->default(0);
            $table->timestamp('otp_last_sent_at')->nullable();
            $table->boolean('phone_verified')->default(false);
            $table->boolean('profile_completed')->default(false);
            $table->boolean('terms_accepted')->default(false);
            $table->string('dial_code')->nullable();
            $table->string('image')->nullable();
            $table->string('password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
            $table->rememberToken();

            $table->unique(['phone']);
            $table->unique(['email']);
            $table->index(['created_at'], 'customers_created_idx');
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->string('street_name')->nullable();
            $table->string('building_name')->nullable();
            $table->string('apartment_number')->nullable();
            $table->string('floor_number')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_default')->default(false);
            $table->string('address_type')->nullable();
            $table->text('national_address')->nullable();
            $table->string('lat')->nullable();
            $table->string('lng')->nullable();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('session_id')->nullable();
            $table->decimal('sub_total', 12, 2)->nullable()->default(0);
            $table->decimal('total', 12, 2)->nullable()->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_option_combination_id')->nullable()->constrained()->nullOnDelete();
            $table->double('quantity')->nullable()->default(0);
            $table->decimal('total', 12, 2)->nullable()->default(0);
            $table->decimal('price', 12, 2)->nullable()->default(0);
            $table->decimal('price_after_discount', 12, 2)->nullable()->default(0);
            $table->text('notes')->nullable();
            $table->json('additions')->nullable();
            // $table->double('discount_value')->nullable()->default(0);
            // $table->double('discount_percentage')->nullable()->default(0);
            // $table->double('discount_type')->nullable()->default(0);
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number');
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('coupon_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('cart_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('parent_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->cascadeOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->json('address_snapshot')->nullable();
            $table->boolean('is_store_pickup')->default(false);
            $table->decimal('paid_from_wallet', 12, 2)->nullable();
            $table->decimal('delivery_cost', 12, 2)->nullable();
            $table->decimal('cod', 12, 2)->nullable();
            $table->decimal('tax', 12, 2)->nullable()->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('sub_total', 12, 2)->nullable();
            $table->decimal('total', 12, 2)->nullable();
            $table->decimal('coupon_discount', 12, 2)->nullable();
            $table->string('ordered_from')->nullable();
            $table->boolean('is_paid')->nullable()->default(false);
            $table->string('transfer_image')->nullable();
            $table->string('type')->nullable();
            $table->string('kind')->default('sale');
            $table->text('notes')->nullable();
            $table->double('customer_rating')->nullable();
            $table->text('customer_review')->nullable();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['created_at'], 'orders_created_idx');
            $table->index(['customer_id'], 'orders_customer_idx');
            $table->index(['is_paid'], 'orders_paid_idx');
            $table->index(['parent_order_id'], 'orders_parent_idx');
            $table->unique(['invoice_number'], 'orders_invoice_number_unique');
            $table->unique(['cart_id'], 'orders_cart_unique');
        });

        Schema::create('order_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('product_rating')->nullable();
            $table->unsignedTinyInteger('store_rating')->nullable();
            $table->text('comment')->nullable();
            $table->string('attachment')->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->unique('order_id');
            $table->index(['is_visible'], 'order_reviews_visible_idx');
            $table->index(['created_at'], 'order_reviews_created_idx');
            $table->index(['customer_id', 'created_at'], 'order_reviews_customer_created_idx');
        });

        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_status_type_id')->constrained('order_status_types')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['order_status_type_id'], 'order_statuses_status_idx');
        });

        Schema::create('customer_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->boolean('is_read')->default(false);
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_item_additions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_item_id')->constrained('cart_items')->onDelete('cascade');
            $table->foreignId('product_addition_id')->constrained('product_additions')->onDelete('cascade');
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('customer_wishlist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->foreignId('parent_order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->string('line_role', 32)->default('sale')->index();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_option_combination_id')->nullable()->constrained('product_option_combinations')->nullOnDelete();
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('coupon_discount', 12, 2)->default(0);
            $table->decimal('tamayouz_discount', 12, 2)->default(0);
            $table->decimal('total_discount', 12, 2)->default(0);
            $table->decimal('final_price', 12, 2)->default(0);
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->integer('quantity')->default(1);
            $table->decimal('sub_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->boolean('is_returned')->default(false);
            $table->integer('return_quantity')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('order_item_additions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->onDelete('cascade');
            $table->foreignId('product_addition_id')->constrained('product_additions')->onDelete('cascade');
            $table->decimal('price', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained('customers')->onDelete('cascade');
            $table->decimal('balance', 12, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')
                ->nullable()
                ->references('id')
                ->on('wallets')
                ->cascadeOnDelete();
            $table->foreignId('customer_id')
                ->nullable()
                ->references('id')
                ->on('customers')
                ->cascadeOnDelete();

            $table->string('type')->nullable()->index();

            $table->decimal('amount', 12, 2)->nullable();

            $table->text('description')->nullable();
            $table->nullableMorphs('source');
            $table->unique(['source_type', 'source_id', 'type'], 'wallet_transactions_source_type_unique');

            $table->timestamps();
        });

        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_option_combination_id')->nullable()->constrained('product_option_combinations')->nullOnDelete();
            $table->integer('quantity_before')->nullable();
            $table->integer('quantity_delta');
            $table->integer('quantity_after')->nullable();
            $table->string('reason', 32);
            $table->nullableMorphs('source');
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
            $table->unique(['order_item_id', 'reason'], 'stock_transactions_item_reason_unique');
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('payment_transaction_number')->index();
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('pending'); // pending, success, failed
            $table->string('payment_method')->nullable();
            $table->json('response_data')->nullable();
            $table->timestamps();
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['coupon_id', 'order_id'], 'coupon_redemptions_coupon_order_unique');
            $table->index(['coupon_id', 'customer_id'], 'coupon_redemptions_coupon_customer_idx');
            $table->index(['coupon_id'], 'coupon_redemptions_coupon_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('stock_transactions');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('order_item_additions');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('customer_wishlist');
        Schema::dropIfExists('cart_item_additions');
        Schema::dropIfExists('customer_messages');
        Schema::dropIfExists('order_statuses');
        Schema::dropIfExists('order_reviews');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('customers');
    }
};
