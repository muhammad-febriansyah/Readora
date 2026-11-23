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
        Schema::create('summary_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('summary_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('status')->default('draft')->index();
            $table->unsignedInteger('word_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['summary_id', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('summary_translations');
    }
};
