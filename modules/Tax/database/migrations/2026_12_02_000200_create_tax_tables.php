<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_class_id')->constrained('tax_classes')->cascadeOnDelete();
            $table->string('name', 100);
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('city', 100)->nullable();
            $table->string('postcode', 50)->nullable();
            $table->decimal('rate', 8, 4);
            $table->integer('priority')->default(1);
            $table->boolean('is_compound')->default(false);
            $table->boolean('applies_to_shipping')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tax_class_id', 'country_id', 'state_id'], 'tax_rate_lookup_idx');
        });

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'tax_class_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreign('tax_class_id')->references('id')->on('tax_classes')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['tax_class_id']);
            });
        }

        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('tax_classes');
    }
};
