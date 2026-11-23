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
        Schema::table('books', function (Blueprint $table) {
            $table->dropUnique(['source_id']);
            $table->dropIndex(['source_updated_at']);
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn([
                'source_id',
                'read_time',
                'is_daily_free',
                'source',
                'source_updated_at',
                'synced_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     *
     * Restores the schema only. The dropped values come back after a full catalog sync on the previous code.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->uuid('source_id')->nullable()->unique()->after('id');
            $table->unsignedSmallInteger('read_time')->nullable()->after('sub_category_id');
            $table->boolean('is_daily_free')->default(false)->after('has_audio');
            $table->string('source')->default('ringkaspaham')->after('is_daily_free');
            $table->timestamp('source_updated_at')->nullable()->index()->after('source_created_at');
            $table->timestamp('synced_at')->nullable()->after('source_updated_at');
        });
    }
};
