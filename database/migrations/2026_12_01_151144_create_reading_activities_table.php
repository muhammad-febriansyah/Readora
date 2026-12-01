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
        Schema::create('reading_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('summary_translation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('summary_chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->date('activity_date');
            $table->string('mode', 10);
            $table->unsignedInteger('seconds')->default(0);
            $table->timestamp('last_activity_at');
            $table->timestamps();

            $table->unique(['user_id', 'activity_date', 'summary_translation_id', 'mode'], 'reading_activities_day_unique');
            $table->index(['user_id', 'last_activity_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reading_activities');
    }
};
