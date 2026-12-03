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
        Schema::table('summary_translations', function (Blueprint $table): void {
            $table->json('key_points')->nullable()->after('word_count');
            $table->text('reflection')->nullable()->after('key_points');
        });

        Schema::table('summary_drafts', function (Blueprint $table): void {
            $table->json('key_points')->nullable()->after('chapters');
            $table->text('reflection')->nullable()->after('key_points');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('summary_translations', function (Blueprint $table): void {
            $table->dropColumn(['key_points', 'reflection']);
        });

        Schema::table('summary_drafts', function (Blueprint $table): void {
            $table->dropColumn(['key_points', 'reflection']);
        });
    }
};
