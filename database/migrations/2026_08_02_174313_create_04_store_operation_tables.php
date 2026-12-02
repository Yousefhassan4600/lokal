<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_types', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('range')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->string('slug')->nullable();
            $table->integer('sort')->default(0);
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('require_confirmation')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->decimal('cod', 12, 2)->default(0);
            $table->string('bank_name')->nullable();
            $table->string('payment_number')->nullable();
            $table->string('payment_account_holder')->nullable();
        });

        Schema::create('sliders', function (Blueprint $table) {
            $table->id();
            $table->string('image')->nullable();
            $table->string('phone_image')->nullable();
            $table->string('url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['deleted_at'], 'sliders_deleted_idx');
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->enum('type', ['percentage', 'fixed'])->default('percentage');
            $table->double('value')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->double('minimum_amount')->nullable();
            $table->integer('num_of_uses')->nullable();
            $table->integer('num_of_uses_per_user')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('apply_highest_discount')->default(true);
            $table->boolean('exclude_discounted_items')->default(false);
            $table->boolean('free_shipping')->default(false);
            $table->boolean('is_home_screen')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('sliders');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('order_status_types');
    }
};
