<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Category;
use App\Models\MembershipPlan;
use App\Models\SubCategory;
use App\Repositories\SettingRepository;
use App\Services\CatalogCache;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class CatalogController extends Controller
{
    private const int AUTHORS_PER_PAGE = 40;

    public function __construct(private ReadableBooks $readableBooks) {}

    /**
     * Public app configuration.
     */
    public function settings(SettingRepository $settings): JsonResponse
    {
        $branding = $settings->branding();
        $content = $settings->group(SettingGroup::Content);
        $general = $settings->group(SettingGroup::General);
        $social = $settings->group(SettingGroup::Social);
        $contact = $settings->group(SettingGroup::Contact);

        return response()->json(['data' => [
            'name' => $branding['name'],
            'tagline' => $general['tagline'],
            'description' => $general['description'],
            'logo_url' => $branding['logo_url'],
            'favicon_url' => $branding['favicon_url'],
            'footer_text' => $general['footer_text'],
            'contact' => [
                'email' => $contact['email'],
                'phone' => $general['contact_phone'],
                'address' => $general['address'],
                'whatsapp' => $contact['whatsapp'],
            ],
            'social' => Arr::only($social, ['instagram', 'tiktok', 'youtube', 'facebook', 'x', 'linkedin', 'telegram']),
            'languages' => $content['languages'],
            'default_locale' => $content['default_locale'],
            'summary_durations' => $content['summary_durations'],
            'app' => $this->appVersions($settings),
        ]]);
    }

    /**
     * App versions from .env, with the store links an admin set in the settings.
     *
     * @return array{android: array<string, mixed>, ios: array<string, mixed>}
     */
    private function appVersions(SettingRepository $settings): array
    {
        $app = (array) config('readora.app');
        $stores = $settings->storeUrls();

        return [
            'android' => [...(array) ($app['android'] ?? []), 'store_url' => $stores['android']],
            'ios' => [...(array) ($app['ios'] ?? []), 'store_url' => $stores['ios']],
        ];
    }

    /**
     * Categories that hold at least one published book.
     */
    public function categories(Request $request, ContentLocaleResolver $locales, CatalogCache $catalogCache): JsonResponse
    {
        $locale = $locales->resolve($request);

        return response()->json(['data' => $catalogCache->remember("api-categories:{$locale->value}", fn (): array => $this->categoryList($locale))]);
    }

    /**
     * @return list<array{id: int, name: string, description: string|null, books_count: int, sub_categories: list<array{id: int, name: string}>}>
     */
    private function categoryList(ContentLocale $locale): array
    {
        $categories = Category::query()
            ->select(['id', 'name'])
            ->whereHas('books', fn ($query) => $this->readableBooks->onlyPublished($query))
            ->withCount(['books' => fn (Builder $query) => $this->readableBooks->onlyPublished($query)])
            ->with([
                'translations' => fn ($query) => $query->select(['id', 'category_id', 'locale', 'name', 'description'])->where('locale', $locale),
                'subCategories' => fn ($query) => $query->select(['id', 'category_id', 'name'])->orderBy('name'),
                'subCategories.translations' => fn ($query) => $query->select(['id', 'sub_category_id', 'locale', 'name'])->where('locale', $locale),
            ])
            ->orderBy('name')
            ->get();

        return $categories->map(fn (Category $category): array => [
            'id' => $category->id,
            'name' => $category->translations->first()->name ?? $category->name,
            'description' => $category->translations->first()?->description,
            'books_count' => (int) $category->getAttribute('books_count'),
            'sub_categories' => $category->subCategories->map(fn (SubCategory $subCategory): array => [
                'id' => $subCategory->id,
                'name' => $subCategory->translations->first()->name ?? $subCategory->name,
            ])->values()->all(),
        ])->values()->all();
    }

    /**
     * Authors of readable books, the most productive first.
     */
    public function authors(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $locale = $locales->resolve($request);
        $authors = $this->readableBooks->authors($locale)
            ->when($validated['search'] ?? null, fn ($query, string $search) => $query->whereLike('name', '%'.addcslashes(trim($search), '%_\\').'%'))
            ->paginate(self::AUTHORS_PER_PAGE);
        $covers = $this->readableBooks->authorCovers($authors->getCollection()->modelKeys(), $locale);

        return response()->json([
            'data' => $authors->getCollection()->map(fn (Author $author): array => [
                'slug' => $author->slug,
                'name' => $author->name,
                'photo_url' => $author->photo_url,
                'covers' => $covers[$author->id] ?? [],
                'books_count' => (int) $author->getAttribute('books_count'),
            ])->values(),
            'meta' => ['current_page' => $authors->currentPage(), 'last_page' => $authors->lastPage(), 'total' => $authors->total()],
        ]);
    }

    /**
     * One author with their bio.
     */
    public function author(Request $request, Author $author, ContentLocaleResolver $locales): JsonResponse
    {
        $locale = $locales->resolve($request);

        $author->load(['translations' => fn ($query) => $query->select(['id', 'author_id', 'locale', 'bio'])->where('locale', $locale)])
            ->loadCount(['books' => fn (Builder $query) => $this->readableBooks->onlyPublished($query)]);

        return response()->json(['data' => [
            'slug' => $author->slug,
            'name' => $author->name,
            'photo_url' => $author->photo_url,
            'covers' => $this->readableBooks->authorCovers([$author->id], $locale)[$author->id] ?? [],
            'bio' => $author->translations->first()?->bio,
            'books_count' => (int) $author->getAttribute('books_count'),
        ]]);
    }

    /**
     * Active membership plans.
     */
    public function plans(CatalogCache $catalogCache): JsonResponse
    {
        return response()->json(['data' => $catalogCache->remember('api-plans', fn (): array => MembershipPlan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get()
            ->map(fn (MembershipPlan $plan): array => [
                'slug' => $plan->slug,
                'name' => $plan->name,
                'description' => $plan->description,
                'price' => $plan->price,
                'compare_at_price' => $plan->compare_at_price,
                'currency' => 'IDR',
                'seats' => $plan->seats,
                'duration_days' => $plan->duration_days,
                'is_lifetime' => $plan->duration_days === null,
            ])
            ->values()
            ->all())]);
    }
}
