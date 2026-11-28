<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookStatus;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    /**
     * Public app configuration.
     */
    public function settings(SettingRepository $settings): JsonResponse
    {
        $branding = $settings->branding();
        $content = $settings->group(SettingGroup::Content);

        return response()->json(['data' => [
            'name' => $branding['name'],
            'logo_url' => $branding['logo_url'],
            'languages' => $content['languages'],
            'default_locale' => $content['default_locale'],
            'summary_durations' => $content['summary_durations'],
        ]]);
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
            ->whereHas('books', fn ($query) => $query->where('status', BookStatus::Published))
            ->withCount(['books' => fn ($query) => $query->where('status', BookStatus::Published)])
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
     * One author with their bio.
     */
    public function author(Request $request, Author $author, ContentLocaleResolver $locales): JsonResponse
    {
        $locale = $locales->resolve($request);

        $author->load(['translations' => fn ($query) => $query->select(['id', 'author_id', 'locale', 'bio'])->where('locale', $locale)])
            ->loadCount(['books' => fn ($query) => $query->where('status', BookStatus::Published)]);

        return response()->json(['data' => [
            'slug' => $author->slug,
            'name' => $author->name,
            'photo_url' => $author->photo_url,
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
