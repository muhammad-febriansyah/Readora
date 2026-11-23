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
            $table->uuid('source_id')->nullable()->unique()->after('id');
            $table->boolean('has_audio')->default(false)->after('tier');
            $table->boolean('is_daily_free')->default(false)->after('has_audio');
            $table->string('rating_source')->nullable()->after('rating_count');
            $table->string('rating_url', 2048)->nullable()->after('rating_source');
            $table->timestamp('source_created_at')->nullable()->after('source');
            $table->timestamp('source_updated_at')->nullable()->index()->after('source_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropUnique(['source_id']);
            $table->dropIndex(['source_updated_at']);
            $table->dropColumn([
                'source_id',
                'has_audio',
                'is_daily_free',
                'rating_source',
                'rating_url',
                'source_created_at',
                'source_updated_at',
            ]);
        });
    }
};
