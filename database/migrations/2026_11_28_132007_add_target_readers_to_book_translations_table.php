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
            $table->json('target_readers')->nullable()->after('learning_points');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('book_translations', function (Blueprint $table): void {
            $table->dropColumn('target_readers');
        });
    }
};
