<?php

namespace App\Http\Controllers;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Enums\SettingGroup;
use App\Repositories\ContentPageRepository;
use App\Repositories\SettingRepository;
use App\Services\ArticleOutline;
use App\Services\ContentLocaleResolver;
use App\Services\PublicSeo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function __construct(private ContentPageRepository $pages, private ContentLocaleResolver $locales, private SettingRepository $settings, private PublicSeo $seo) {}

    /**
     * Published posts in one language, seven to a page.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $locale = $request->filled('locale') ? $this->locales->resolve($request) : $this->defaultLocale();
        $search = filled($filters['search'] ?? null) ? trim($filters['search']) : null;

        return Inertia::render('blog/index', [
            'posts' => $this->pages->paginatePosts($locale, $search),
            'filters' => ['search' => $search, 'locale' => $locale->value],
            'locales' => $this->localeOptions(),
            'footer' => $this->settings->publicFooter(),
            'seo' => $this->seo->page('Blog', 'Tips membangun kebiasaan membaca, cara memilih buku, dan kabar fitur terbaru Readora.', locale: $locale->value),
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
        $this->pages->recordView($post, $request->session());

        return Inertia::render('blog/show', [
            'post' => [
                'slug' => $post->slug,
                'title' => $translation->title,
                'excerpt' => $translation->excerpt,
                'body' => $article['html'],
                'reading_minutes' => $translation->reading_minutes,
                'cover_url' => $post->cover_url,
                'published_at' => $post->published_at?->toIso8601String(),
                'views_count' => $post->views_count,
                'locale' => $translation->locale->value,
                'locales' => $this->pages->localesOf($post),
            ],
            'headings' => $article['headings'],
            'related' => $this->pages->latestPosts($translation->locale, 3, $post->id),
            'locales' => $this->localeOptions(),
            'footer' => $this->settings->publicFooter(),
            'seo' => $this->seo->page($translation->title, $translation->excerpt, $post->cover_url, 'article', $translation->locale->value, [
                $this->seo->article($translation->title, $translation->excerpt, $post->cover_url, $post->published_at?->toIso8601String(), $post->updated_at?->toIso8601String(), $translation->locale->value),
            ]),
        ]);
    }

    /**
     * The site's own language. The website copy is written in it, so the blog list starts there
     * instead of following the browser.
     */
    private function defaultLocale(): ContentLocale
    {
        return ContentLocale::tryFrom((string) $this->settings->group(SettingGroup::Content)['default_locale']) ?? ContentLocale::Indonesian;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function localeOptions(): array
    {
        return array_map(fn (ContentLocale $locale): array => ['value' => $locale->value, 'label' => $locale->label()], ContentLocale::cases());
    }
}
