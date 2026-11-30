<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('formal_name', 191)->nullable();
            $table->string('slug', 191)->unique();
            $table->string('email', 191)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website', 255)->nullable();
            $table->foreignId('logo_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('cover_id')->nullable()->constrained('media')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('address', 255)->nullable();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('city_name', 100)->nullable();
            $table->string('zip', 20)->nullable();
            $table->json('social_links')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('products_count')->default(0);
            $table->timestamp('approved_at')->nullable();
            $table->string('meta_title', 191)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vendor_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 30)->default('staff');
            $table->timestamps();

            $table->unique(['vendor_id', 'user_id']);
        });

        Schema::create('vendor_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('created_by_vendor')->default(false);
            $table->timestamp('first_order_at')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'user_id']);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->foreign('vendor_id')->references('id')->on('vendors')->cascadeOnDelete();
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreign('vendor_id')->references('id')->on('vendors')->nullOnDelete();
        });

        Schema::table('media', function (Blueprint $table) {
            $table->foreign('vendor_id')->references('id')->on('vendors')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropForeign(['vendor_id']);
        });

        Schema::dropIfExists('vendor_customers');
        Schema::dropIfExists('vendor_user');
        Schema::dropIfExists('vendors');
    }
};
