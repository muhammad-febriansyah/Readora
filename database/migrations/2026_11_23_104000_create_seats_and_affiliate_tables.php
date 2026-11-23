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
        Schema::table('memberships', function (Blueprint $table): void {
            $table->foreignId('parent_membership_id')->nullable()->after('order_id')->constrained('memberships')->cascadeOnDelete();
        });

        Schema::create('membership_invites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();

            $table->index(['membership_id', 'redeemed_at']);
        });

        Schema::create('affiliates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->unsignedTinyInteger('commission_percent')->default(10);
            $table->string('status', 20)->default('pending');
            $table->timestamps();

            $table->index('status');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('affiliate_id')->nullable()->after('coupon_id')->constrained()->nullOnDelete();
        });

        Schema::create('referral_conversions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('order_total');
            $table->unsignedBigInteger('commission');
            $table->string('status', 20)->default('earned');
            $table->timestamp('available_at');
            $table->timestamps();

            $table->index(['affiliate_id', 'status', 'available_at']);
        });

        Schema::create('withdrawal_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('bank_name', 60);
            $table->text('account_number');
            $table->text('account_holder');
            $table->string('status', 20)->default('pending');
            $table->string('admin_note', 500)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['affiliate_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawal_requests');
        Schema::dropIfExists('referral_conversions');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('affiliate_id');
        });

        Schema::dropIfExists('affiliates');
        Schema::dropIfExists('membership_invites');

        Schema::table('memberships', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_membership_id');
        });
    }
};
