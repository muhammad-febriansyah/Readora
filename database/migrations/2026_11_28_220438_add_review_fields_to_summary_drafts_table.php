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
            $table->string('knowledge', 8)->nullable()->after('chapters');
            $table->json('claims')->nullable()->after('knowledge');
            $table->json('flagged_phrases')->nullable()->after('claims');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('summary_drafts', function (Blueprint $table): void {
            $table->dropColumn(['knowledge', 'claims', 'flagged_phrases']);
        });
    }
};
