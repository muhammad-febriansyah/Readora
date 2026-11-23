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
        Schema::table('books', function (Blueprint $table) {
            $table->string('status')->default('draft')->index()->after('tier');
            $table->string('access_level')->default('premium')->after('status');
            $table->timestamp('managed_at')->nullable()->index()->after('source_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['managed_at']);
            $table->dropColumn(['status', 'access_level', 'managed_at']);
        });
    }
};
