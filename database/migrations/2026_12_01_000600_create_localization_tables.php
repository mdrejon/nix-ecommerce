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
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->char('code', 3)->unique();
            $table->string('symbol', 10);
            $table->string('custom_symbol', 10)->nullable();
            $table->decimal('exchange_rate', 16, 8)->default(1);
            $table->string('symbol_position', 30)->default('before');
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('code', 10)->unique();
            $table->string('flag', 10)->nullable();
            $table->string('direction', 30)->default('ltr');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('language_code', 10);
            $table->string('group', 50)->default('*');
            $table->string('key', 500);
            $table->text('value');
            $table->timestamps();

            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $table->unique(['language_code', 'group', 'key'], 'translations_unique');
            }
        });

        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `translations` ADD UNIQUE `translations_unique` (`language_code`, `group`, `key`(191))');
        }

        Schema::create('model_translations', function (Blueprint $table) {
            $table->id();
            $table->morphs('translatable');
            $table->string('locale', 10);
            $table->string('field', 50);
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->unique(['translatable_type', 'translatable_id', 'locale', 'field'], 'model_translations_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_translations');
        Schema::dropIfExists('translations');
        Schema::dropIfExists('languages');
        Schema::dropIfExists('currencies');
    }
};
