<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('content_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 10);
            $table->string('slug');
            $table->string('cover_image_path')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'slug']);
            $table->index(['type', 'is_published', 'published_at']);
        });

        Schema::create('content_page_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('content_page_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 2);
            $table->string('title');
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->timestamps();

            $table->unique(['content_page_id', 'locale']);
        });

        $now = now();

        DB::table('content_pages')->insert(array_map(fn (string $slug): array => [
            'type' => 'page',
            'slug' => $slug,
            'is_published' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ], ['privacy', 'terms', 'refund']));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_page_translations');
        Schema::dropIfExists('content_pages');
    }
};
