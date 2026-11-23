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
            $table->dropColumn(['cover_image_url', 'rating_url']);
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
            $table->text('cover_image_url')->nullable()->after('sub_category_id');
            $table->string('rating_url', 2048)->nullable()->after('rating_count');
        });
    }
};
