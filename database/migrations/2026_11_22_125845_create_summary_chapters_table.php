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
        Schema::create('summary_chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('summary_translation_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title');
            $table->longText('content');
            $table->unsignedInteger('audio_start_seconds')->nullable();
            $table->timestamps();

            $table->unique(['summary_translation_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('summary_chapters');
    }
};
