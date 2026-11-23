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
            $table->dropColumn(['cover_source_url', 'has_audio', 'rating_source']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * Restores the schema only. The dropped values are not recovered.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->text('cover_source_url')->nullable()->after('cover_image_path');
            $table->string('rating_source')->nullable()->after('rating_count');
            $table->boolean('has_audio')->default(false)->after('tier');
        });
    }
};
