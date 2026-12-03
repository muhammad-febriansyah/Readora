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
            $table->boolean('auto_apply')->default(false)->after('notes');
            $table->boolean('auto_voice')->default(false)->after('auto_apply');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('summary_drafts', function (Blueprint $table): void {
            $table->dropColumn(['auto_apply', 'auto_voice']);
        });
    }
};
