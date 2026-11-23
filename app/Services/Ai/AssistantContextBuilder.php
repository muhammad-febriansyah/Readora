<?php

namespace App\Services\Ai;

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AssistantContextBuilder
{
    private const int BOOK_CONTEXT_CHARACTERS = 12000;

    private const int CATALOG_RESULTS = 5;

    private const int SEARCH_KEYWORDS = 5;

    /**
     * Reference text for the model. It comes from stored content, so it is passed as data.
     */
    public function build(string $message, ?Book $book, ContentLocale $locale): string
    {
        $reference = $book !== null && $book->status === BookStatus::Published
            ? $this->bookContext($book, $locale)
            : $this->catalogContext($message, $locale);

        return '<catalog>'.str_ireplace(['<catalog>', '</catalog>'], '', $reference).'</catalog>';
    }

    /**
     * The longest published summary of a book in the requested language.
     */
    public function publishedSummaryText(Book $book, ContentLocale $locale, int $maxCharacters): ?string
    {
        $translation = SummaryTranslation::query()
            ->where('locale', $locale)
            ->where('status', SummaryStatus::Published)
            ->whereHas('summary', fn ($query) => $query->where('book_id', $book->id))
            ->orderByDesc(Summary::query()->select('duration_minutes')->whereColumn('summaries.id', 'summary_translations.summary_id'))
            ->with(['chapters' => fn ($query) => $query->orderBy('position')->select(['id', 'summary_translation_id', 'position', 'title', 'content'])])
            ->first(['id', 'summary_id']);

        if ($translation === null || $translation->chapters->isEmpty()) {
            return null;
        }

        return Str::limit(
            $translation->chapters->map(fn (SummaryChapter $chapter): string => "## {$chapter->title}\n".strip_tags($chapter->content))->implode("\n\n"),
            $maxCharacters,
        );
    }

    private function bookContext(Book $book, ContentLocale $locale): string
    {
        $translation = BookTranslation::query()
            ->where('book_id', $book->id)
            ->where('locale', $locale)
            ->first(['id', 'title', 'overview']);

        return implode("\n", array_filter([
            'Judul: '.($translation->title ?? $book->title),
            'Penulis: '.$book->author,
            filled($translation?->overview) ? 'Gambaran: '.strip_tags($translation->overview) : null,
            $this->publishedSummaryText($book, $locale, self::BOOK_CONTEXT_CHARACTERS),
        ]));
    }

    private function catalogContext(string $message, ContentLocale $locale): string
    {
        $keywords = $this->keywords($message);

        if ($keywords->isEmpty()) {
            return 'Tidak ada buku yang cocok.';
        }

        $books = Book::query()
            ->where('status', BookStatus::Published)
            ->where(function ($query) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $pattern = '%'.addcslashes($keyword, '\\%_').'%';
                    $query->orWhereLike('title', $pattern)->orWhereLike('author', $pattern);
                }
            })
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)->select(['id', 'book_id', 'locale', 'title', 'overview'])])
            ->limit(self::CATALOG_RESULTS)
            ->get(['id', 'slug', 'title', 'author']);

        if ($books->isEmpty()) {
            return 'Tidak ada buku yang cocok.';
        }

        return $books->map(function (Book $book): string {
            $translation = $book->translations->first();
            $overview = Str::limit(strip_tags((string) $translation?->overview), 300);

            return "- {$book->slug}: ".($translation->title ?? $book->title)." oleh {$book->author}. {$overview}";
        })->implode("\n");
    }

    /**
     * @return Collection<int, string>
     */
    private function keywords(string $message): Collection
    {
        return Str::of($message)
            ->lower()
            ->matchAll('/[\p{L}\p{N}]{4,}/u')
            ->unique()
            ->take(self::SEARCH_KEYWORDS)
            ->values();
    }
}
