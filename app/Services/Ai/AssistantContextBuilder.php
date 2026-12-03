<?php

namespace App\Services\Ai;

use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Services\ReadableBooks;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AssistantContextBuilder
{
    /**
     * Enough for the longest summaries. Longer ones lose the end of every chapter instead of whole chapters.
     */
    private const int BOOK_CONTEXT_CHARACTERS = 60000;

    private const int RECOMMENDED_BOOKS = 12;

    private const int CATALOG_RESULTS = 5;

    private const int SEARCH_KEYWORDS = 5;

    public function __construct(private ReadableBooks $readableBooks) {}

    /**
     * Reference text for the model. It comes from stored content, so it is passed as data.
     *
     * @param  Collection<int, SummaryChapter>|null  $chapters  Every chapter of the room's book.
     */
    public function build(string $message, User $user, ?Book $book, ContentLocale $locale, ?Collection $chapters = null, ?SummaryChapter $focus = null): string
    {
        $reference = $book !== null && $this->readableBooks->canOpen($book)
            ? $this->bookContext($book, $locale, $chapters ?? $this->chapters($book, $locale), $focus)
            : $this->catalogContext($message, $user, $locale);

        return '<catalog>'.str_ireplace(['<catalog>', '</catalog>'], '', $reference).'</catalog>';
    }

    /**
     * The chapters of the longest summary of a book that can be opened in this language.
     *
     * @return Collection<int, SummaryChapter>
     */
    public function chapters(Book $book, ContentLocale $locale): Collection
    {
        $translation = SummaryTranslation::query()
            ->tap(fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale))
            ->whereHas('summary', fn ($query) => $query->where('book_id', $book->id))
            ->orderByDesc(Summary::query()->select('duration_minutes')->whereColumn('summaries.id', 'summary_translations.summary_id'))
            ->first(['id', 'summary_id']);

        return $translation === null
            ? collect()
            : $translation->chapters()->with('translation:id,summary_id')->orderBy('position')->get(['id', 'summary_translation_id', 'position', 'title', 'content'])->toBase();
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
            $translation->chapters->map(fn (SummaryChapter $chapter): string => "## {$chapter->title}\n".$chapter->plainText())->implode("\n\n"),
            $maxCharacters,
        );
    }

    /**
     * @param  Collection<int, SummaryChapter>  $chapters
     */
    private function bookContext(Book $book, ContentLocale $locale, Collection $chapters, ?SummaryChapter $focus): string
    {
        $translation = BookTranslation::query()
            ->where('book_id', $book->id)
            ->where('locale', $locale)
            ->first(['id', 'title', 'overview']);

        return implode("\n", array_filter([
            'Judul: '.($translation->title ?? $book->title),
            'Penulis: '.$book->author,
            filled($translation?->overview) ? 'Gambaran: '.strip_tags($translation->overview) : null,
            $focus === null ? null : 'Daftar bab: '.$chapters->map(fn (SummaryChapter $chapter): string => "Bab {$chapter->position} {$chapter->title}")->implode('; '),
            $focus === null ? null : 'Yang sedang dibahas hanya bab ini:',
            $this->chapterTexts($focus === null ? $chapters : collect([$focus])),
        ]));
    }

    /**
     * @param  Collection<int, SummaryChapter>  $chapters
     */
    private function chapterTexts(Collection $chapters): string
    {
        $texts = $chapters->map(fn (SummaryChapter $chapter): string => $chapter->plainText());
        $total = (int) $texts->sum(fn (string $text): int => mb_strlen($text));

        return $chapters->values()->map(function (SummaryChapter $chapter, int $index) use ($texts, $total): string {
            $text = (string) $texts->values()->get($index);
            $share = $total > self::BOOK_CONTEXT_CHARACTERS
                ? (int) floor(mb_strlen($text) * self::BOOK_CONTEXT_CHARACTERS / $total)
                : mb_strlen($text);

            return "## Bab {$chapter->position}: {$chapter->title}\n".Str::limit($text, $share);
        })->implode("\n\n");
    }

    /**
     * Books that match the message, then books that fit the member.
     */
    private function catalogContext(string $message, User $user, ContentLocale $locale): string
    {
        $keywords = $this->keywords($message);
        $details = ['translations' => fn ($query) => $query->where('locale', $locale)->select(['id', 'book_id', 'locale', 'title', 'overview'])];

        $matches = $keywords->isEmpty() ? collect() : $this->readableBooks->query($locale)
            ->where(function ($query) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $pattern = '%'.addcslashes($keyword, '\\%_').'%';
                    $query->orWhereLike('title', $pattern)->orWhereLike('author', $pattern);
                }
            })
            ->limit(self::CATALOG_RESULTS)
            ->get();

        $categoryIds = array_values($user->interests()->pluck('categories.id')->all());
        $books = $matches->concat($this->readableBooks->recommendedFor($user, $locale, $categoryIds, self::RECOMMENDED_BOOKS))->unique('id');
        EloquentCollection::make($books->all())->load($details);

        if ($books->isEmpty()) {
            return 'Tidak ada buku yang cocok.';
        }

        return $books->map(function (Book $book): string {
            $translation = $book->translations->first();
            $authors = $book->authors->pluck('name')->implode(', ');
            $overview = Str::limit(strip_tags((string) $translation?->overview), 300);

            return "- {$book->slug}: ".($translation->title ?? $book->title)." oleh {$authors}. {$overview}";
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
