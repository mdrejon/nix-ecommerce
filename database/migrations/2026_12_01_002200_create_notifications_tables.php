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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60);
            $table->string('name', 150);
            $table->string('subject', 255);
            $table->longText('body');
            $table->json('variables')->nullable();
            $table->string('language_code', 10)->default('en');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['slug', 'language_code']);
        });

        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60);
            $table->string('name', 150);
            $table->text('body');
            $table->json('variables')->nullable();
            $table->string('language_code', 10)->default('en');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['slug', 'language_code']);
        });

        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60);
            $table->string('audience', 30);
            $table->json('channels');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['event', 'audience']);
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 10);
            $table->string('recipient', 191);
            $table->string('event', 60);
            $table->string('subject', 255)->nullable();
            $table->string('status', 30);
            $table->text('error')->nullable();
            $table->nullableMorphs('notifiable');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('notification_settings');
        Schema::dropIfExists('sms_templates');
        Schema::dropIfExists('email_templates');
        Schema::dropIfExists('notifications');
    }
};
