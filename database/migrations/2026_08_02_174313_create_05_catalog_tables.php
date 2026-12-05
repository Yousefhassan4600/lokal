<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_best')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->integer('parent_id')->nullable();
            $table->integer('sort')->default(0);
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->string('banner')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_best')->default(false);
            $table->boolean('is_home_screen')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->integer('parent_id')->nullable();
            $table->integer('sort')->default(0);
            $table->string('slug')->nullable();
            $table->string('type')->default('text');
            $table->string('value')->nullable()->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('additions', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->longText('description')->nullable();
            $table->string('slug')->nullable();
            $table->double('price')->nullable()->default(0);
            $table->string('images')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_required_notes')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->string('slug')->nullable();
            $table->enum('type', ['clients', 'products'])->default('products');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_home_screen')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->text('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('text_color')->nullable();
            $table->string('background_color')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->integer('sort')->default(1);
            $table->text('name')->nullable();
            $table->longText('description')->nullable();
            $table->string('slug')->nullable();
            $table->text('image')->nullable();
            // 3D shop racks: the garment photographed on its hanger, facing front and turned side-on.
            $table->string('front_image')->nullable();
            $table->string('side_image')->nullable();
            $table->text('images')->nullable();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->cascadeOnDelete();
            $table->double('price')->nullable();
            $table->double('cost_price')->nullable();
            $table->enum('discount_type', ['percentage', 'fixed'])->nullable();
            $table->double('discount_value')->nullable();
            $table->double('price_after_discount')->nullable();
            $table->integer('max_num_in_order')->nullable();
            $table->enum('quantity_level', ['product', 'options'])->default('product');
            $table->integer('quantity')->nullable();
            $table->integer('min_quantity')->nullable();
            $table->string('sku')->nullable();
            $table->string('sku_image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(true);
            $table->boolean('is_best')->default(false);
            $table->boolean('is_home_screen')->default(false);
            $table->double('rating')->default(5.0);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['is_active'], 'products_active_idx');
            $table->index(['deleted_at'], 'products_deleted_idx');
            $table->index(['created_at'], 'products_created_idx');
            $table->index(['sort', 'id'], 'products_sort_id_idx');
            $table->unique(['sku'], 'products_sku_unique');
            $table->unique(['slug'], 'products_slug_unique');
        });

        Schema::create('product_additions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('addition_id')->nullable()->constrained('additions')->cascadeOnDelete();
            $table->double('price')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('product_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('groups')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->string('image')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('options')->cascadeOnDelete();
            $table->double('price')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('product_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('tag_id')->nullable()->constrained('tags')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('product_option_combinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->string('image')->nullable();
            $table->double('price')->nullable();
            $table->double('cost_price')->nullable();
            $table->enum('discount_type', ['percentage', 'fixed'])->nullable();
            $table->double('discount_value')->nullable();
            $table->double('price_after_discount')->nullable();
            $table->integer('max_num_in_order')->nullable();
            $table->integer('quantity')->nullable();
            $table->integer('min_quantity')->nullable();
            $table->string('sku')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('product_option_combination_ids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_combination_id')->nullable()->constrained('product_option_combinations')->cascadeOnDelete();
            $table->foreignId('product_option_id')->nullable()->constrained('product_options')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_option_combination_ids');
        Schema::dropIfExists('product_option_combinations');
        Schema::dropIfExists('product_tags');
        Schema::dropIfExists('product_options');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_groups');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('product_additions');
        Schema::dropIfExists('products');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('groups');
        Schema::dropIfExists('additions');
        Schema::dropIfExists('options');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('brands');
    }
};
