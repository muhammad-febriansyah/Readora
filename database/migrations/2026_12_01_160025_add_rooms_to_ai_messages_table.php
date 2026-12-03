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
        Schema::table('ai_messages', function (Blueprint $table): void {
            $table->string('mode', 10)->nullable();
            $table->foreignId('summary_chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->json('sources')->nullable();
            $table->json('suggestions')->nullable();
            $table->json('quiz')->nullable();
            $table->json('book_slugs')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_messages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('summary_chapter_id');
            $table->dropColumn(['mode', 'sources', 'suggestions', 'quiz', 'book_slugs']);
        });
    }
};
