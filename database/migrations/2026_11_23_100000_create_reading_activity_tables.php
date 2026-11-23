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
        Schema::create('reading_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('summary_translation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('summary_chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('last_audio_second')->default(0);
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_read_at');
            $table->timestamps();

            $table->unique(['user_id', 'summary_translation_id']);
            $table->index(['user_id', 'last_read_at']);
            $table->index('last_read_at');
        });

        Schema::create('saved_books', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'book_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('highlights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('summary_chapter_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('start_offset');
            $table->unsignedInteger('end_offset');
            $table->string('quote', 2000);
            $table->string('color', 20)->default('yellow');
            $table->string('note', 1000)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'summary_chapter_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('summary_chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['user_id', 'book_id']);
            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('reading_streaks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('current_days')->default(0);
            $table->unsignedInteger('longest_days')->default(0);
            $table->date('last_activity_on')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reading_streaks');
        Schema::dropIfExists('notes');
        Schema::dropIfExists('highlights');
        Schema::dropIfExists('saved_books');
        Schema::dropIfExists('reading_progress');
    }
};
