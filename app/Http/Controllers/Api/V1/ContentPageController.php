<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Http\Controllers\Controller;
use App\Models\ContentPage;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentPageController extends Controller
{
    /**
     * List published blog posts in the language.
     */
    public function blog(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $locale = $locales->resolve($request);

        $posts = ContentPage::query()
            ->where('type', ContentPageType::Blog)
            ->where('is_published', true)
            ->whereHas('translations', fn ($query) => $query->where('locale', $locale))
            ->with(['translations' => fn ($query) => $query->select(['id', 'content_page_id', 'locale', 'title', 'excerpt', 'reading_minutes'])->where('locale', $locale)])
            ->latest('published_at')
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $posts->getCollection()->map(fn (ContentPage $post): array => [
                'slug' => $post->slug,
                'title' => $post->translations->first()->title,
                'excerpt' => $post->translations->first()->excerpt,
                'reading_minutes' => $post->translations->first()->reading_minutes,
                'cover_url' => $post->cover_url,
                'published_at' => $post->published_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $posts->currentPage(), 'last_page' => $posts->lastPage(), 'total' => $posts->total()],
        ]);
    }

    /**
     * Show one published blog post.
     */
    public function blogPost(Request $request, string $slug, ContentLocaleResolver $locales): JsonResponse
    {
        return $this->published(ContentPageType::Blog, $slug, $locales->resolve($request));
    }

    /**
     * Show one published static page such as the privacy policy.
     */
    public function page(Request $request, string $slug, ContentLocaleResolver $locales): JsonResponse
    {
        return $this->published(ContentPageType::Page, $slug, $locales->resolve($request));
    }

    private function published(ContentPageType $type, string $slug, ContentLocale $locale): JsonResponse
    {
        $page = ContentPage::query()
            ->where('type', $type)
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)])
            ->firstOrFail();
        $translation = $page->translations->first();

        abort_if($translation === null, 404);

        return response()->json(['data' => [
            'slug' => $page->slug,
            'title' => $translation->title,
            'excerpt' => $translation->excerpt,
            'body' => $translation->body,
            'reading_minutes' => $translation->reading_minutes,
            'cover_url' => $page->cover_url,
            'locale' => $locale->value,
            'published_at' => $page->published_at?->toIso8601String(),
            'updated_at' => $page->updated_at?->toIso8601String(),
        ]]);
    }
}
