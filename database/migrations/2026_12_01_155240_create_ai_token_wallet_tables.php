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
        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('membership_plan_id')->nullable()->change();
            $table->foreignId('ai_top_up_package_id')->nullable()->after('membership_plan_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('ai_tokens')->nullable()->after('ai_top_up_package_id');
        });

        Schema::create('ai_token_balances', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('balance')->default(0);
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('ai_token_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('feature', 40)->nullable();
            $table->bigInteger('amount');
            $table->unsignedBigInteger('balance_after');
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'id']);
        });

        Schema::create('deep_dive_unlocks', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deep_dive_report_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->primary(['user_id', 'deep_dive_report_id']);
        });
    }

    /**
     * Reverse the migrations. Top-up orders have no membership plan, so they must be gone first.
     */
    public function down(): void
    {
        if (DB::table('orders')->whereNotNull('ai_top_up_package_id')->exists()) {
            throw new RuntimeException('Top-up orders exist. Rolling back would lose financial records.');
        }

        Schema::dropIfExists('deep_dive_unlocks');
        Schema::dropIfExists('ai_token_transactions');
        Schema::dropIfExists('ai_token_balances');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ai_top_up_package_id');
            $table->dropColumn('ai_tokens');
            $table->unsignedBigInteger('membership_plan_id')->nullable(false)->change();
        });
    }
};
