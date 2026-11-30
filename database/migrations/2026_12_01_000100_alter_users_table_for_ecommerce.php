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
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 150)->change();
            $table->string('email', 191)->nullable()->change();
            $table->string('phone', 30)->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->unsignedBigInteger('avatar_id')->nullable()->index()->after('password');
            $table->string('designation', 100)->nullable()->after('avatar_id');
            $table->string('gender', 30)->nullable()->after('designation');
            $table->date('birthday')->nullable()->after('gender');
            $table->string('status', 30)->default('active')->index()->after('birthday');
            $table->string('locale', 10)->nullable()->after('status');
            $table->timestamp('last_login_at')->nullable()->after('locale');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropIndex(['avatar_id']);
            $table->dropIndex(['status']);
            $table->dropUnique(['phone']);
            $table->dropColumn([
                'phone',
                'phone_verified_at',
                'avatar_id',
                'designation',
                'gender',
                'birthday',
                'status',
                'locale',
                'last_login_at',
                'last_login_ip',
            ]);
        });
    }
};
