<?php

namespace App\Http\Controllers;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Repositories\ContentPageRepository;
use App\Services\ArticleOutline;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function __construct(private ContentPageRepository $pages, private ContentLocaleResolver $locales) {}

    /**
     * Published posts in one language, loaded a page at a time.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $locale = $this->locales->resolve($request);
        $search = filled($filters['search'] ?? null) ? trim($filters['search']) : null;

        return Inertia::render('blog/index', [
            'posts' => Inertia::scroll(fn () => $this->pages->paginatePosts($locale, $search)),
            'filters' => ['search' => $search, 'locale' => $locale->value],
            'locales' => $this->localeOptions(),
        ]);
    }

    /**
     * One published post, in the requested language when it has one.
     */
    public function show(Request $request, string $slug, ArticleOutline $outline): Response
    {
        $post = $this->pages->findPublished(ContentPageType::Blog, $slug);
        abort_if($post === null, 404);

        $translation = $this->pages->translationFor($post, $this->locales->resolve($request));
        abort_if($translation === null, 404);

        $article = $outline->build($translation->body);

        return Inertia::render('blog/show', [
            'post' => [
                'slug' => $post->slug,
                'title' => $translation->title,
                'excerpt' => $translation->excerpt,
                'body' => $article['html'],
                'reading_minutes' => $translation->reading_minutes,
                'cover_url' => $post->cover_url,
                'published_at' => $post->published_at?->toIso8601String(),
                'locale' => $translation->locale->value,
                'locales' => $this->pages->localesOf($post),
            ],
            'headings' => $article['headings'],
            'related' => $this->pages->latestPosts($translation->locale, 3, $post->id),
            'locales' => $this->localeOptions(),
        ]);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function localeOptions(): array
    {
        return array_map(fn (ContentLocale $locale): array => ['value' => $locale->value, 'label' => $locale->label()], ContentLocale::cases());
    }
}
