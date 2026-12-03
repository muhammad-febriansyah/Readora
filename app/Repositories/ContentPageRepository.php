<?php

namespace App\Repositories;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;

/**
 * Published blog posts and pages for the public website.
 *
 * @phpstan-type PostCard array{
 *     slug: string,
 *     title: string,
 *     excerpt: ?string,
 *     reading_minutes: int,
 *     cover_url: ?string,
 *     published_at: ?string,
 *     views_count: int,
 *     locales: list<string>,
 * }
 */
class ContentPageRepository
{
    private const string VIEWED_SESSION_KEY = 'blog.viewed';

    /**
     * How many viewed posts a session remembers.
     */
    private const int VIEWED_MEMORY = 200;

    /**
     * The newest published posts that have a translation in the language.
     *
     * @return list<PostCard>
     */
    public function latestPosts(ContentLocale $locale, int $limit, ?int $exceptId = null): array
    {
        return array_values($this->postsIn($locale)
            ->when($exceptId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->limit($limit)
            ->get()
            ->map(fn (ContentPage $post): array => $this->card($post, $locale))
            ->all());
    }

    /**
     * Published posts in the language, optionally matching a search in the title or excerpt.
     *
     * @return LengthAwarePaginator<int, PostCard>
     */
    public function paginatePosts(ContentLocale $locale, ?string $search, int $perPage = 7): LengthAwarePaginator
    {
        return $this->postsIn($locale)
            ->when($search, fn (Builder $query, string $search) => $query->whereHas('translations', fn (Builder $query) => $query
                ->where('locale', $locale)
                ->where(fn (Builder $query) => $query
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('excerpt', 'like', '%'.$search.'%'))))
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (ContentPage $post): array => $this->card($post, $locale));
    }

    /**
     * A published post or page with all of its translations, or null when there is none.
     */
    public function findPublished(ContentPageType $type, string $slug): ?ContentPage
    {
        return ContentPage::query()
            ->where('type', $type)
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with('translations')
            ->first();
    }

    /**
     * The translation in the language, else the first one in the language order.
     */
    public function translationFor(ContentPage $page, ContentLocale $locale): ?ContentPageTranslation
    {
        return $page->translations->firstWhere('locale', $locale)
            ?? collect(ContentLocale::cases())
                ->map(fn (ContentLocale $fallback): ?ContentPageTranslation => $page->translations->firstWhere('locale', $fallback))
                ->filter()
                ->first();
    }

    /**
     * Languages the page is written in, in the language order.
     *
     * @return list<string>
     */
    public function localesOf(ContentPage $page): array
    {
        $written = $page->translations->map(fn (ContentPageTranslation $translation): string => $translation->locale->value)->all();

        return array_values(array_filter(ContentLocale::values(), fn (string $locale): bool => in_array($locale, $written, true)));
    }

    /**
     * Count a reader's first visit to a post in this session; reloads and language switches do not count again.
     */
    public function recordView(ContentPage $post, Session $session): void
    {
        /** @var list<int> $viewed */
        $viewed = $session->get(self::VIEWED_SESSION_KEY, []);

        if (in_array($post->id, $viewed, true)) {
            return;
        }

        ContentPage::withoutTimestamps(fn () => $post->increment('views_count'));
        $session->put(self::VIEWED_SESSION_KEY, array_slice([...$viewed, $post->id], -self::VIEWED_MEMORY));
    }

    /**
     * @return Builder<ContentPage>
     */
    private function postsIn(ContentLocale $locale): Builder
    {
        return ContentPage::query()
            ->where('type', ContentPageType::Blog)
            ->where('is_published', true)
            ->whereHas('translations', fn (Builder $query) => $query->where('locale', $locale))
            ->with(['translations' => fn ($query) => $query->select(['id', 'content_page_id', 'locale', 'title', 'excerpt', 'reading_minutes'])])
            ->latest('published_at')
            ->latest('id');
    }

    /**
     * @return PostCard
     */
    private function card(ContentPage $post, ContentLocale $locale): array
    {
        /** @var ContentPageTranslation $translation */
        $translation = $post->translations->firstWhere('locale', $locale);

        return [
            'slug' => $post->slug,
            'title' => $translation->title,
            'excerpt' => $translation->excerpt,
            'reading_minutes' => $translation->reading_minutes,
            'cover_url' => $post->cover_url,
            'published_at' => $post->published_at?->toIso8601String(),
            'views_count' => $post->views_count,
            'locales' => $this->localesOf($post),
        ];
    }
}
