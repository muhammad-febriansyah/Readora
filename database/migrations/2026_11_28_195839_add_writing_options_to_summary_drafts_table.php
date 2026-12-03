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
            $table->unsignedTinyInteger('chapter_count')->nullable()->after('notes');
            $table->string('style', 16)->nullable()->after('chapter_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('summary_drafts', function (Blueprint $table): void {
            $table->dropColumn(['chapter_count', 'style']);
        });
    }
};
