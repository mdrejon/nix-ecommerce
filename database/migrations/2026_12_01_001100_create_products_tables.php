<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->char('code', 15)->unique();
            $table->string('name', 255);
            $table->string('slug', 255);
            $table->string('type', 30)->default('simple')->index();
            $table->boolean('is_virtual')->default(false);
            $table->boolean('is_downloadable')->default(false);
            $table->string('sku', 100)->nullable()->index();
            $table->string('barcode', 100)->nullable()->index();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->foreignId('thumbnail_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('video_url', 500)->nullable();
            $table->decimal('regular_price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable()->index();
            $table->decimal('cost_price', 15, 2)->nullable();
            $table->decimal('min_price', 15, 2)->default(0)->index();
            $table->decimal('max_price', 15, 2)->default(0);
            $table->string('external_url', 500)->nullable();
            $table->string('external_button_text', 100)->nullable();
            $table->unsignedBigInteger('tax_class_id')->nullable()->index();
            $table->unsignedBigInteger('shipping_class_id')->nullable()->index();
            $table->decimal('weight', 10, 3)->nullable();
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('width', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();
            $table->boolean('manage_stock')->default(true);
            $table->integer('stock_qty')->default(0);
            $table->string('stock_status', 30)->default('in_stock')->index();
            $table->string('backorders', 30)->default('no');
            $table->integer('low_stock_threshold')->nullable();
            $table->boolean('hide_stock')->default(false);
            $table->boolean('sold_individually')->default(false);
            $table->unsignedInteger('min_order_qty')->default(1);
            $table->unsignedInteger('max_order_qty')->nullable();
            $table->boolean('allow_cod')->default(true);
            $table->string('estimated_delivery', 100)->nullable();
            $table->string('warranty_type', 30)->nullable();
            $table->string('warranty_period', 50)->nullable();
            $table->text('warranty_policy')->nullable();
            $table->text('purchase_note')->nullable();
            $table->timestamp('available_from')->nullable();
            $table->timestamp('available_to')->nullable();
            $table->json('channels')->nullable();
            $table->integer('download_limit')->nullable();
            $table->integer('download_expiry_days')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_refundable')->default(true);
            $table->smallInteger('refund_days')->nullable();
            $table->boolean('reviews_enabled')->default(true);
            $table->string('status', 30)->default('draft');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('total_sales')->default(0)->index();
            $table->unsignedInteger('views')->default(0);
            $table->string('meta_title', 191)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('meta_keywords', 255)->nullable();
            $table->foreignId('meta_image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['vendor_id', 'status']);
            $table->index(['status', 'min_price']);

            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $table->unique('slug', 'products_slug_unique');
            }
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `products` ADD UNIQUE `products_slug_unique` (`slug`(191))');
            DB::statement('ALTER TABLE `products` ADD FULLTEXT `products_search_fulltext` (`name`, `short_description`)');
        }

        Schema::create('category_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);

            $table->unique(['category_id', 'product_id']);
            $table->index('product_id');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->timestamps();
        });

        Schema::create('product_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();

            $table->unique(['product_id', 'tag_id']);
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->nullable()->constrained('attributes')->cascadeOnDelete();
            $table->string('custom_name', 100)->nullable();
            $table->json('custom_values')->nullable();
            $table->boolean('used_for_variation')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['product_id', 'attribute_id']);
        });

        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained('attributes')->cascadeOnDelete();
            $table->foreignId('attribute_value_id')->constrained('attribute_values')->cascadeOnDelete();

            $table->unique(['product_id', 'attribute_value_id']);
            $table->index(['attribute_value_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('product_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('category_product');
        Schema::dropIfExists('products');
    }
};
