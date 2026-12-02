<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give screenshot titles and captions a text per language. The current text becomes the
     * Indonesian one, so nothing shown on the website changes.
     */
    public function up(): void
    {
        Schema::table('app_screenshots', function (Blueprint $table) {
            $table->json('title_translations')->nullable()->after('title');
            $table->json('caption_translations')->nullable()->after('caption');
        });

        DB::table('app_screenshots')->orderBy('id')->each(function (object $screenshot): void {
            DB::table('app_screenshots')->where('id', $screenshot->id)->update([
                'title_translations' => json_encode(['id' => $screenshot->title]),
                'caption_translations' => $screenshot->caption !== null ? json_encode(['id' => $screenshot->caption]) : null,
            ]);
        });

        Schema::table('app_screenshots', function (Blueprint $table) {
            $table->dropColumn(['title', 'caption']);
        });

        Schema::table('app_screenshots', function (Blueprint $table) {
            $table->renameColumn('title_translations', 'title');
            $table->renameColumn('caption_translations', 'caption');
        });
    }

    /**
     * Keep only the Indonesian text, or the first language that has one.
     */
    public function down(): void
    {
        Schema::table('app_screenshots', function (Blueprint $table) {
            $table->string('title_text', 80)->default('')->after('title');
            $table->string('caption_text', 200)->nullable()->after('caption');
        });

        DB::table('app_screenshots')->orderBy('id')->each(function (object $screenshot): void {
            $title = array_filter((array) json_decode((string) $screenshot->title, true));
            $caption = array_filter((array) json_decode((string) $screenshot->caption, true));

            DB::table('app_screenshots')->where('id', $screenshot->id)->update([
                'title_text' => $title['id'] ?? reset($title) ?: '',
                'caption_text' => $caption['id'] ?? (reset($caption) ?: null),
            ]);
        });

        Schema::table('app_screenshots', function (Blueprint $table) {
            $table->dropColumn(['title', 'caption']);
        });

        Schema::table('app_screenshots', function (Blueprint $table) {
            $table->renameColumn('title_text', 'title');
            $table->renameColumn('caption_text', 'caption');
        });
    }
};
