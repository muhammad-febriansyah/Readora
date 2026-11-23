<?php

use App\Services\AuthorNameParser;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('author_book', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('author_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['author_id', 'book_id']);
            $table->index(['book_id', 'position']);
        });

        $this->backfillAuthors();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('author_book');
        DB::table('authors')->delete();
    }

    /**
     * Create author records from the existing free-text author column.
     */
    private function backfillAuthors(): void
    {
        $parser = new AuthorNameParser;
        $authorIds = [];
        $now = now();

        DB::table('books')
            ->whereNotNull('author')
            ->select(['id', 'author'])
            ->orderBy('id')
            ->chunkById(200, function ($books) use ($parser, &$authorIds, $now): void {
                $links = [];

                foreach ($books as $book) {
                    $linkedAuthors = [];

                    foreach ($parser->parse($book->author) as $position => $name) {
                        $slug = Str::slug($name) ?: 'penulis-'.substr(md5($name), 0, 10);

                        $authorIds[$slug] ??= DB::table('authors')->insertGetId([
                            'slug' => $slug,
                            'name' => $name,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        if (isset($linkedAuthors[$authorIds[$slug]])) {
                            continue;
                        }

                        $linkedAuthors[$authorIds[$slug]] = true;
                        $links[] = [
                            'author_id' => $authorIds[$slug],
                            'book_id' => $book->id,
                            'position' => $position,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($links !== []) {
                    DB::table('author_book')->insert($links);
                }
            });
    }
};
