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
            $table->unsignedInteger('reflection_audio_start_seconds')->nullable()->after('reflection');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('summary_translations', function (Blueprint $table): void {
            $table->dropColumn('reflection_audio_start_seconds');
        });
    }
};
