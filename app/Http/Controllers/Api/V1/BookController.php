<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\Author;
use App\Models\Book;
use App\Models\Summary;
use App\Services\ContentAccess;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    /**
     * List published books readable in the requested language.
     */
    public function index(Request $request, ContentLocaleResolver $locales): AnonymousResourceCollection
    {
        $locale = $locales->resolve($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'sub_category' => ['nullable', 'integer'],
            'author' => ['nullable', 'string', 'max:255'],
            'access' => ['nullable', Rule::enum(BookAccessLevel::class)],
            'featured' => ['nullable', 'boolean'],
            'popular' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['newest', 'title', 'rating', 'popular'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $books = Book::query()
            ->select(['id', 'slug', 'title', 'category_id', 'sub_category_id', 'cover_image_path', 'rating', 'rating_count', 'is_featured', 'is_popular', 'tier', 'access_level', 'created_at'])
            ->where('status', BookStatus::Published)
            ->whereHas('summaries.translations', fn ($query) => $query->where('locale', $locale)->where('status', SummaryStatus::Published))
            ->with($this->listRelations($locale))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $pattern = '%'.addcslashes(trim($search), '%_\\').'%';

                $query->where(fn ($query) => $query
                    ->whereLike('title', $pattern)
                    ->orWhereLike('author', $pattern)
                    ->orWhereRelation('translations', 'title', 'like', $pattern));
            })
            ->when($filters['category'] ?? null, fn ($query, int|string $category) => $query->where('category_id', $category))
            ->when($filters['sub_category'] ?? null, fn ($query, int|string $subCategory) => $query->where('sub_category_id', $subCategory))
            ->when($filters['author'] ?? null, fn ($query, string $author) => $query->whereRelation('authors', 'slug', $author))
            ->when($filters['access'] ?? null, fn ($query, string $access) => $query->where('access_level', $access))
            ->when($request->boolean('featured'), fn ($query) => $query->where('is_featured', true))
            ->when($request->boolean('popular'), fn ($query) => $query->where('is_popular', true));

        match ($filters['sort'] ?? 'newest') {
            'title' => $books->orderBy('title'),
            'rating' => $books->orderByDesc('rating')->orderByDesc('rating_count'),
            'popular' => $books->orderByDesc('rating_count'),
            default => $books->latest()->latest('id'),
        };

        return BookResource::collection($books->paginate((int) ($filters['per_page'] ?? 20))->withQueryString())
            ->additional(['locale' => $locale->value]);
    }

    /**
     * Show one published book with the durations available in the language.
     */
    public function show(Request $request, Book $book, ContentLocaleResolver $locales, ContentAccess $access): JsonResponse
    {
        abort_unless($book->status === BookStatus::Published, 404);

        $locale = $locales->resolve($request);

        $book->load([
            ...$this->listRelations($locale),
            'authors.translations' => fn ($query) => $query->select(['id', 'author_id', 'locale', 'bio'])->where('locale', $locale),
            'translations' => fn ($query) => $query->select(['id', 'book_id', 'locale', 'title', 'overview', 'learning_points', 'author_bio', 'tags'])->where('locale', $locale),
            'summaries' => fn ($query) => $query->select(['id', 'book_id', 'duration_minutes'])
                ->whereHas('translations', fn ($query) => $query->where('locale', $locale)->where('status', SummaryStatus::Published))
                ->orderBy('duration_minutes'),
            'summaries.translations' => fn ($query) => $query->select(['id', 'summary_id', 'locale', 'status', 'word_count'])
                ->where('locale', $locale)
                ->where('status', SummaryStatus::Published),
            'summaries.translations.audio:id,summary_translation_id,status,duration_seconds',
        ]);

        abort_if($book->summaries->isEmpty(), 404);

        $translation = $book->translations->first();
        $canReadFull = $access->canReadFull($request->user('sanctum'), $book);

        return response()->json(['data' => [
            ...(new BookResource($book))->toArray($request),
            'locale' => $locale->value,
            'overview' => $translation?->overview,
            'learning_points' => $translation->learning_points ?? [],
            'tags' => $translation->tags ?? [],
            'author_bio' => $translation?->author_bio,
            'author_profiles' => $book->authors->map(fn (Author $author): array => [
                'slug' => $author->slug,
                'name' => $author->name,
                'photo_url' => $author->photo_url,
                'bio' => $author->translations->first()?->bio,
            ])->values(),
            'can_read_full' => $canReadFull,
            'summaries' => $book->summaries->map(function (Summary $summary): array {
                $summaryTranslation = $summary->translations->first();

                return [
                    'id' => $summary->id,
                    'duration_minutes' => $summary->duration_minutes,
                    'word_count' => $summaryTranslation?->word_count,
                    'has_audio' => $summaryTranslation?->audio?->status?->value === 'ready',
                    'audio_duration_seconds' => $summaryTranslation?->audio?->duration_seconds,
                ];
            })->values(),
        ]]);
    }

    /**
     * @return array<int|string, mixed>
     */
    private function listRelations(ContentLocale $locale): array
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
