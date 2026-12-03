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
        Schema::table('book_translations', function (Blueprint $table): void {
            $table->string('narration_voice', 40)->nullable();
            $table->string('narration_style', 20)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('book_translations', function (Blueprint $table): void {
            $table->dropColumn(['narration_voice', 'narration_style']);
        });
    }
};
