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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');
            $table->decimal('balance', 15, 2)->default(0);
            $table->decimal('pending_balance', 15, 2)->default(0);
            $table->char('currency', 3);
            $table->timestamps();

            $table->unique(['owner_type', 'owner_id']);
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
            $table->string('type', 30);
            $table->string('direction', 30);
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('balance_after', 15, 2)->nullable();
            $table->char('currency', 3);
            $table->nullableMorphs('reference');
            $table->string('status', 30)->default('completed');
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vendor_id', 'type']);
        });

        Schema::create('withdrawal_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->nullable()->constrained('vendors')->cascadeOnDelete();
            $table->nullableMorphs('owner');
            $table->string('type', 30);
            $table->text('details');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->morphs('owner');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('wallet_id')->constrained('wallets')->restrictOnDelete();
            $table->foreignId('withdrawal_method_id')->nullable()->constrained('withdrawal_methods')->nullOnDelete();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('fee', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->char('currency', 3);
            $table->string('method_type', 30);
            $table->text('method_details');
            $table->string('status', 30)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('payout_reference', 191)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('withdrawal_methods');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('wallets');
    }
};
