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
        Schema::table('summary_drafts', function (Blueprint $table): void {
            $table->unsignedSmallInteger('target_words')->nullable()->after('chapter_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('summary_drafts', function (Blueprint $table): void {
            $table->dropColumn('target_words');
        });
    }
};
