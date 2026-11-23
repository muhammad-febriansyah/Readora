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
            $table->renameColumn('cover_image', 'cover_image_url');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->decimal('rating', 3, 2)->nullable()->after('cover_image_url');
            $table->unsignedInteger('rating_count')->default(0)->after('rating');
            $table->boolean('is_featured')->default(false)->after('rating_count');
            $table->boolean('is_popular')->default(false)->after('is_featured');
            $table->json('tags')->nullable()->after('is_popular');
            $table->string('tier')->nullable()->index()->after('tags');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['tier']);
            $table->dropColumn(['rating', 'rating_count', 'is_featured', 'is_popular', 'tags', 'tier']);
        });

        Schema::table('books', function (Blueprint $table) {
            $table->renameColumn('cover_image_url', 'cover_image');
        });
    }
};
