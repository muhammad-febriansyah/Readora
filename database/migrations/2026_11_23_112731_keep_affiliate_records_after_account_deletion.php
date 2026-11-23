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
        Schema::table('affiliates', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('affiliates', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations. Detached financial records keep the column nullable instead of being deleted.
     */
    public function down(): void
    {
        $hasDetachedAffiliates = DB::table('affiliates')->whereNull('user_id')->exists();

        Schema::table('affiliates', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('affiliates', function (Blueprint $table) use ($hasDetachedAffiliates) {
            if (! $hasDetachedAffiliates) {
                $table->foreignId('user_id')->nullable(false)->change();
            }

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
