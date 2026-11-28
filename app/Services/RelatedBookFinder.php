<?php

namespace App\Services;

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;

/**
 * Picks related books automatically: same author first, then the same sub-category,
 * then the same category, ordered by popularity. Only books readable in the language are returned.
 */
class RelatedBookFinder
{
    public const int LIMIT = 6;

    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * IDs of related books in display order.
     *
     * @return list<int>
     */
    public function ids(Book $book, ContentLocale $locale, int $limit = self::LIMIT): array
    {
        return $this->catalogCache->remember("related-books:{$book->id}:{$locale->value}:{$limit}", fn (): array => $this->find($book, $locale, $limit));
    }

    /**
     * @return list<int>
     */
    private function find(Book $book, ContentLocale $locale, int $limit): array
    {
        $authorIds = $book->authors()->pluck('authors.id')->all();

        return Book::query()
            ->whereKeyNot($book->id)
            ->where('status', BookStatus::Published)
            ->whereHas('summaries.translations', fn (Builder $query) => $query->where('locale', $locale)->where('status', SummaryStatus::Published))
            ->where(fn (Builder $query) => $query
                ->where('category_id', $book->category_id)
                ->when($authorIds !== [], fn (Builder $query) => $query->orWhereHas('authors', fn (Builder $query) => $query->whereIn('authors.id', $authorIds))))
            ->withCount(['authors as shared_authors_count' => fn (Builder $query) => $query->whereIn('authors.id', $authorIds === [] ? [0] : $authorIds)])
            ->orderByDesc('shared_authors_count')
            ->when($book->sub_category_id !== null, fn (Builder $query) => $query->orderByRaw('CASE WHEN sub_category_id = ? THEN 0 ELSE 1 END', [$book->sub_category_id]))
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$book->category_id])
            ->orderByDesc('is_popular')
            ->orderByDesc('rating_count')
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }
}
