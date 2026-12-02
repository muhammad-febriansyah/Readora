<?php

use App\Models\ContentPageTranslation;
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
        Schema::table('content_page_translations', function (Blueprint $table) {
            $table->unsignedSmallInteger('reading_minutes')->default(1)->after('body');
        });

        // The blog list shows it without loading every body.
        DB::table('content_page_translations')->orderBy('id')->select(['id', 'body'])->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('content_page_translations')
                    ->where('id', $row->id)
                    ->update(['reading_minutes' => ContentPageTranslation::minutesFor((string) $row->body)]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_page_translations', function (Blueprint $table) {
            $table->dropColumn('reading_minutes');
        });
    }
};
