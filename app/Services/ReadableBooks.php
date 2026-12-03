<?php

namespace App\Services;

use App\Enums\AudioStatus;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\ReadingProgress;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Books the app may list: published, with at least one published summary in the language. The
 * preview catalog of local development lists every book.
 */
class ReadableBooks
{
    /**
     * @return Builder<Book>
     */
    public function query(ContentLocale $locale): Builder
    {
        return Book::query()
            ->select(['id', 'slug', 'title', 'category_id', 'sub_category_id', 'cover_image_path', 'rating', 'rating_count', 'is_featured', 'is_popular', 'tier', 'access_level', 'created_at'])
            ->tap(fn (Builder $query) => $this->onlyReadable($query, $locale))
            ->with($this->listRelations($locale));
    }

    /**
     * Whether unfinished content may be listed, for designing the app with real books. Never outside local.
     */
    public function isPreview(): bool
    {
        return (bool) config('readora.preview_catalog') && app()->environment('local', 'testing');
    }

    /**
     * Whether the app may open this book, comment on it, or save it.
     */
    public function canOpen(Book $book): bool
    {
        return $this->isPreview() || $book->status === BookStatus::Published;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $books
     * @return Builder<TModel>
     */
    public function onlyPublished(Builder $books): Builder
    {
        return $this->isPreview() ? $books : $books->where('status', BookStatus::Published);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $books
     * @return Builder<TModel>
     */
    public function onlyReadable(Builder $books, ContentLocale $locale): Builder
    {
        return $this->isPreview() ? $books : $this->onlyPublished($books)
            ->whereHas('summaries.translations', fn ($query) => $query->where('locale', $locale)->where('status', SummaryStatus::Published));
    }

    /**
     * Translations the app may open: in this language and published, or any in the preview catalog.
     *
     * @param  Builder<*>|Relation<*, *, *>  $translations
     */
    public function onlyOpenTranslations(Builder|Relation $translations, ContentLocale $locale): void
    {
        $translations->where('locale', $locale);

        if (! $this->isPreview()) {
            $translations->where('status', SummaryStatus::Published);
        }
    }

    /**
     * Whether a translation can be opened, when it is already loaded.
     */
    public function isOpenTranslation(SummaryTranslation $translation): bool
    {
        return $this->isPreview() || $translation->status === SummaryStatus::Published;
    }

    /**
     * Whether the audio can be played. The preview catalog also plays audio that is older than its text.
     */
    public function isPlayable(?SummaryAudio $audio): bool
    {
        return $audio !== null
            && $audio->file_path !== null
            && ($audio->status === AudioStatus::Ready || ($this->isPreview() && $audio->status === AudioStatus::Stale));
    }

    /**
     * Books with audio the app can play.
     *
     * @param  Builder<Book>  $books
     */
    public function onlyWithAudio(Builder $books, ContentLocale $locale): void
    {
        $statuses = $this->isPreview() ? [AudioStatus::Ready, AudioStatus::Stale] : [AudioStatus::Ready];

        $books->whereHas('summaries.translations', fn ($query) => $query
            ->tap(fn ($query) => $this->onlyOpenTranslations($query, $locale))
            ->whereHas('audio', fn ($query) => $query->whereIn('status', $statuses)->whereNotNull('file_path')));
    }

    /**
     * Authors of readable books, with the number of books as `books_count`, the most productive first.
     *
     * @return Builder<Author>
     */
    public function authors(ContentLocale $locale): Builder
    {
        return Author::query()
            ->select(['id', 'slug', 'name', 'photo_path'])
            ->whereHas('books', fn (Builder $query) => $this->onlyReadable($query, $locale))
            ->withCount(['books' => fn (Builder $query) => $this->onlyReadable($query, $locale)])
            ->orderByDesc('books_count')
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * Covers of each author's readable books, the most popular first, for the
     * author tiles of the app. Authors without a readable cover are left out.
     *
     * @param  array<int, int|string>  $authorIds
     * @return array<int, list<string>>
     */
    public function authorCovers(array $authorIds, ContentLocale $locale, int $limit = 3): array
    {
        if ($authorIds === []) {
            return [];
        }

        return Book::query()
            ->select(['books.id', 'books.cover_image_path', 'author_book.author_id'])
            ->join('author_book', 'author_book.book_id', '=', 'books.id')
            ->whereIn('author_book.author_id', $authorIds)
            ->whereNotNull('books.cover_image_path')
            ->tap(fn (Builder $query) => $this->onlyReadable($query, $locale))
            ->orderByDesc('books.is_popular')
            ->orderByDesc('books.rating_count')
            ->orderBy('books.id')
            ->get()
            ->groupBy(fn (Book $book): int => (int) $book->getAttribute('author_id'))
            ->map(fn (Collection $books): array => array_values($books->take($limit)->map(fn (Book $book): string => (string) $book->cover_url)->all()))
            ->all();
    }

    /**
     * Readable books the member has not finished in any duration or language.
     *
     * @return Builder<Book>
     */
    public function unfinishedBy(User $user, ContentLocale $locale): Builder
    {
        return $this->query($locale)->whereDoesntHave('summaryTranslations', fn ($query) => $query->whereIn(
            'summary_translations.id',
            ReadingProgress::query()->select('summary_translation_id')->where('user_id', $user->id)->whereNotNull('completed_at'),
        ));
    }

    /**
     * Unfinished books from these categories in turn, the most popular of each category first.
     *
     * @param  list<int>  $categoryIds
     * @return Builder<Book>
     */
    public function inTurns(User $user, ContentLocale $locale, array $categoryIds): Builder
    {
        return $this->unfinishedBy($user, $locale)
            ->whereIn('category_id', $categoryIds)
            ->orderByRaw('ROW_NUMBER() OVER (PARTITION BY category_id ORDER BY is_popular DESC, rating_count DESC, id)')
            ->orderByDesc('rating_count')
            ->orderBy('id');
    }

    /**
     * Books for the member: their interests in turn, filled up with popular books.
     *
     * @param  list<int>  $categoryIds
     * @return Collection<int, Book>
     */
    public function recommendedFor(User $user, ContentLocale $locale, array $categoryIds, int $limit): Collection
    {
        $books = $categoryIds === [] ? new Collection : $this->inTurns($user, $locale, $categoryIds)->limit($limit)->get();

        if ($books->count() >= $limit) {
            return $books;
        }

        return $books->concat($this->unfinishedBy($user, $locale)
            ->whereKeyNot($books->modelKeys())
            ->orderByDesc('is_popular')
            ->orderByDesc('rating_count')
            ->orderBy('id')
            ->limit($limit - $books->count())
            ->get());
    }

    /**
     * Relations that BookResource reads.
     *
     * @return array<int|string, mixed>
     */
    public function listRelations(ContentLocale $locale): array
    {
        return [
            'translations' => fn ($query) => $query->select(['id', 'book_id', 'locale', 'title'])->where('locale', $locale),
            'authors:id,slug,name,photo_path',
            'category:id,name',
            'category.translations' => fn ($query) => $query->select(['id', 'category_id', 'locale', 'name'])->where('locale', $locale),
            'subCategory:id,name',
            'subCategory.translations' => fn ($query) => $query->select(['id', 'sub_category_id', 'locale', 'name'])->where('locale', $locale),
        ];
    }
}
