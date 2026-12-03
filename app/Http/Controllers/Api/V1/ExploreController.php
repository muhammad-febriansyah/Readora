<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookAccessLevel;
use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Services\CatalogCache;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Everything the explore tab of the app shows, in one request. The same for every reader.
 */
class ExploreController extends Controller
{
    private const int ROW_LIMIT = 10;

    private const int AUTHORS_LIMIT = 12;

    public function __construct(private ReadableBooks $readableBooks) {}

    public function __invoke(Request $request, ContentLocaleResolver $locales, CatalogCache $catalogCache): JsonResponse
    {
        $locale = $locales->resolve($request);

        return response()->json([
            'data' => $catalogCache->remember("api-explore:{$locale->value}", fn (): array => $this->content($request, $locale)),
            'locale' => $locale->value,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function content(Request $request, ContentLocale $locale): array
    {
        return [
            'topics' => $this->topics($locale),
            'popular' => $this->row($request, $this->books($locale)->orderByDesc('rating_count')),
            'newest' => $this->row($request, $this->books($locale)->latest()),
            'free' => $this->row($request, $this->books($locale)->where('access_level', BookAccessLevel::Free)->orderByDesc('rating_count')),
            'audio' => $this->row($request, $this->books($locale)->tap(fn (Builder $query) => $this->readableBooks->onlyWithAudio($query, $locale))->orderByDesc('rating_count')),
            'authors' => $this->authors($locale),
        ];
    }

    /**
     * @return Builder<Book>
     */
    private function books(ContentLocale $locale): Builder
    {
        return $this->readableBooks->query($locale);
    }

    /**
     * @param  Builder<Book>  $books
     * @return list<array<string, mixed>>
     */
    private function row(Request $request, Builder $books): array
    {
        return array_values($books->orderByDesc('id')->limit(self::ROW_LIMIT)->get()
            ->map(fn (Book $book): array => (new BookResource($book))->resolve($request))
            ->all());
    }

    /**
     * Topics with readable books, the largest first.
     *
     * @return list<array{id: int, name: string, books_count: int}>
     */
    private function topics(ContentLocale $locale): array
    {
        return array_values(Category::query()
            ->select(['id', 'name'])
            ->withCount(['books' => fn (Builder $query) => $this->readableBooks->onlyReadable($query, $locale)])
            ->with(['translations' => fn ($query) => $query->select(['id', 'category_id', 'locale', 'name'])->where('locale', $locale)])
            ->orderByDesc('books_count')
            ->orderBy('name')
            ->get()
            ->filter(fn (Category $category): bool => (int) $category->getAttribute('books_count') > 0)
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->translations->first()->name ?? $category->name,
                'books_count' => (int) $category->getAttribute('books_count'),
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function authors(ContentLocale $locale): array
    {
        $authors = $this->readableBooks->authors($locale)->limit(self::AUTHORS_LIMIT)->get();
        $covers = $this->readableBooks->authorCovers($authors->modelKeys(), $locale);

        return array_values($authors
            ->map(fn (Author $author): array => [
                'slug' => $author->slug,
                'name' => $author->name,
                'photo_url' => $author->photo_url,
                'covers' => $covers[$author->id] ?? [],
                'books_count' => (int) $author->getAttribute('books_count'),
            ])
            ->all());
    }
}
