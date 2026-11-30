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
        Schema::create('popups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('type', 30);
            $table->string('title', 191)->nullable();
            $table->text('content')->nullable();
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('logo_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('button_title', 100)->nullable();
            $table->string('button_link', 500)->nullable();
            $table->string('page_link', 500)->nullable();
            $table->json('pages')->nullable();
            $table->string('position', 30)->default('center');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->integer('delay_seconds')->default(3);
            $table->string('frequency', 30)->default('once_per_session');
            $table->boolean('login_enabled')->default(false);
            $table->json('design')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 191)->unique();
            $table->string('status', 30)->default('subscribed');
            $table->char('token', 40)->unique();
            $table->string('source', 30)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('subscribed_at');
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscribers');
        Schema::dropIfExists('popups');
    }
};
