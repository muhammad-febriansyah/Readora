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
        Schema::create('flashcards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('highlight_id')->nullable()->constrained()->nullOnDelete();
            $table->string('front', 1000);
            $table->string('back', 2000);
            $table->unsignedSmallInteger('interval_days')->default(0);
            $table->unsignedSmallInteger('ease_percent')->default(250);
            $table->unsignedSmallInteger('repetitions')->default(0);
            $table->timestamp('next_review_at');
            $table->timestamps();

            $table->index(['user_id', 'next_review_at']);
        });

        Schema::create('playlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('playlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['playlist_id', 'book_id']);
            $table->index(['playlist_id', 'position']);
        });

        Schema::create('reading_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('goal', 500)->nullable();
            $table->date('target_date')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
        });

        Schema::create('reading_plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reading_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['reading_plan_id', 'book_id']);
            $table->index(['reading_plan_id', 'position']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('show_on_leaderboard')->default(false)->after('deactivated_at');
        });

        Schema::table('reading_progress', function (Blueprint $table): void {
            $table->index('completed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reading_progress', function (Blueprint $table): void {
            $table->dropIndex(['completed_at']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('show_on_leaderboard');
        });

        Schema::dropIfExists('reading_plan_items');
        Schema::dropIfExists('reading_plans');
        Schema::dropIfExists('playlist_items');
        Schema::dropIfExists('playlists');
        Schema::dropIfExists('flashcards');
    }
};
