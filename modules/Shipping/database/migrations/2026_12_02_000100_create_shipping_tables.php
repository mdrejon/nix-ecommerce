<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('shipping_zone_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $table->foreignId('country_id')->constrained('countries')->cascadeOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->cascadeOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->cascadeOnDelete();
            $table->string('zip_pattern', 50)->nullable();

            $table->index(['country_id', 'state_id', 'city_id'], 'shipping_zone_loc_idx');
        });

        Schema::create('shipping_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained('shipping_zones')->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('name', 100);
            $table->decimal('cost', 15, 2)->default(0);
            $table->string('cost_type', 30)->default('per_order');
            $table->boolean('is_taxable')->default(false);
            $table->string('free_requirement', 40)->nullable();
            $table->decimal('min_amount', 15, 2)->nullable();
            $table->json('class_costs')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'shipping_class_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreign('shipping_class_id')->references('id')->on('shipping_classes')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['shipping_class_id']);
            });
        }

        Schema::dropIfExists('shipping_methods');
        Schema::dropIfExists('shipping_classes');
        Schema::dropIfExists('shipping_zone_locations');
        Schema::dropIfExists('shipping_zones');
    }
};
