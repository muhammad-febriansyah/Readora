<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookAccessLevel;
use App\Enums\ContentLocale;
use App\Enums\DeepDiveStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Http\Resources\V1\ReadingProgressResource;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\BookLike;
use App\Models\DeepDiveReport;
use App\Models\ReadingProgress;
use App\Models\SavedBook;
use App\Models\SearchLog;
use App\Models\Summary;
use App\Models\User;
use App\Services\ContentAccess;
use App\Services\ContentLocaleResolver;
use App\Services\CoverColor;
use App\Services\ReadableBooks;
use App\Services\RelatedBookFinder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    private const int RECOMMENDATIONS_LIMIT = 20;

    public function __construct(private RelatedBookFinder $relatedBookFinder, private ReadableBooks $readableBooks) {}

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
            'audio' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
            'popular' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['newest', 'title', 'rating', 'popular'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'typing' => ['nullable', 'boolean'],
        ]);

        $books = $this->readableBooks->query($locale)
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $pattern = '%'.addcslashes(trim((string) preg_replace('/\s+/u', ' ', $search)), '%_\\').'%';

                $query->where(fn ($query) => $query
                    ->whereLike('title', $pattern)
                    ->orWhereLike('author', $pattern)
                    ->orWhereRelation('translations', 'title', 'like', $pattern));
            })
            ->when($filters['category'] ?? null, fn ($query, int|string $category) => $query->where('category_id', $category))
            ->when($filters['sub_category'] ?? null, fn ($query, int|string $subCategory) => $query->where('sub_category_id', $subCategory))
            ->when($filters['author'] ?? null, fn ($query, string $author) => $query->whereRelation('authors', 'slug', $author))
            ->when($filters['access'] ?? null, fn ($query, string $access) => $query->where('access_level', $access))
            ->when($request->boolean('audio'), fn ($query) => $this->readableBooks->onlyWithAudio($query, $locale))
            ->when($request->boolean('featured'), fn ($query) => $query->where('is_featured', true))
            ->when($request->boolean('popular'), fn ($query) => $query->where('is_popular', true));

        match ($filters['sort'] ?? 'newest') {
            'title' => $books->orderBy('title'),
            'rating' => $books->orderByDesc('rating')->orderByDesc('rating_count'),
            'popular' => $books->orderByDesc('rating_count'),
            default => $books->latest()->latest('id'),
        };

        $paginator = $books->paginate((int) ($filters['per_page'] ?? 20))->withQueryString();

        // Half-typed words would drown out what readers really look for.
        if (! $request->boolean('typing')) {
            $this->logSearch($filters['search'] ?? null, $locale, $paginator->currentPage(), $paginator->total());
        }

        $this->markSaved($request, $paginator->getCollection());

        return BookResource::collection($paginator)->additional(['locale' => $locale->value]);
    }

    /**
     * Tell the signed-in member which books of the page they saved.
     *
     * @param  Collection<int, Book>  $books
     */
    private function markSaved(Request $request, Collection $books): void
    {
        $user = $request->user('sanctum');

        if ($user === null) {
            return;
        }

        $savedIds = SavedBook::query()->where('user_id', $user->id)->whereIn('book_id', $books->modelKeys())->pluck('book_id')->flip();

        $books->each(fn (Book $book) => $book->setAttribute('is_saved', $savedIds->has($book->id)));
    }

    /**
     * Books for the member: their interests in turn, filled up with popular books. Finished books are left out.
     */
    public function recommendations(Request $request, ContentLocaleResolver $locales): AnonymousResourceCollection
    {
        $locale = $locales->resolve($request);
        $user = $request->user();
        $categoryIds = $user->interests()->pluck('categories.id')->all();

        $books = $this->readableBooks->recommendedFor($user, $locale, array_values($categoryIds), self::RECOMMENDATIONS_LIMIT);

        return BookResource::collection($books)->additional(['is_personalized' => $categoryIds !== [], 'locale' => $locale->value]);
    }

    /**
     * Show one published book with the durations available in the language.
     */
    public function show(Request $request, Book $book, ContentLocaleResolver $locales, ContentAccess $access, CoverColor $coverColor): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        $locale = $locales->resolve($request);

        $book->load([
            ...$this->readableBooks->listRelations($locale),
            'authors.translations' => fn ($query) => $query->select(['id', 'author_id', 'locale', 'bio'])->where('locale', $locale),
            'translations' => fn ($query) => $query->select(['id', 'book_id', 'locale', 'title', 'overview', 'learning_points', 'target_readers', 'tags'])->where('locale', $locale),
            'summaries' => fn ($query) => $query->select(['id', 'book_id', 'duration_minutes'])
                ->whereHas('translations', fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale))
                ->orderBy('duration_minutes'),
            'summaries.translations' => fn ($query) => $query->select(['id', 'summary_id', 'locale', 'status', 'word_count'])
                ->tap(fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale)),
            'summaries.translations.audio:id,summary_translation_id,status,file_path,duration_seconds',
        ]);

        abort_if($book->summaries->isEmpty() && ! $this->readableBooks->isPreview(), 404);

        $translation = $book->translations->first();
        $user = $request->user('sanctum');
        $canReadFull = $access->canReadFull($user, $book);
        $progressRecords = $this->progressRecords($user, $book);
        $authorCovers = $this->readableBooks->authorCovers($book->authors->modelKeys(), $locale);

        return response()->json(['data' => [
            ...(new BookResource($book))->toArray($request),
            'cover_color' => $coverColor->of($book->cover_image_path),
            'locale' => $locale->value,
            'overview' => $translation?->overview,
            'learning_points' => $translation->learning_points ?? [],
            'target_readers' => $translation->target_readers ?? [],
            'tags' => $translation->tags ?? [],
            'author_bio' => $book->authors->map(fn (Author $author): ?string => $author->translations->first()?->bio)->filter()->first(),
            'author_profiles' => $book->authors->map(fn (Author $author): array => [
                'slug' => $author->slug,
                'name' => $author->name,
                'photo_url' => $author->photo_url,
                'covers' => $authorCovers[$author->id] ?? [],
                'bio' => $author->translations->first()?->bio,
            ])->values(),
            'can_read_full' => $canReadFull,
            'is_liked' => $user !== null && BookLike::query()->where('user_id', $user->id)->where('book_id', $book->id)->exists(),
            'likes_count' => BookLike::query()->where('book_id', $book->id)->count(),
            'is_saved' => $user !== null && SavedBook::query()->where('user_id', $user->id)->where('book_id', $book->id)->exists(),
            'summaries' => $book->summaries->map(function (Summary $summary) use ($progressRecords, $request): array {
                $summaryTranslation = $summary->translations->first();
                $progress = $progressRecords->get($summaryTranslation?->id);

                return [
                    'id' => $summary->id,
                    'duration_minutes' => $summary->duration_minutes,
                    'word_count' => $summaryTranslation?->word_count,
                    'has_audio' => $this->readableBooks->isPlayable($summaryTranslation?->audio),
                    'audio_duration_seconds' => $summaryTranslation?->audio?->duration_seconds,
                    'progress' => $progress === null ? null : (new ReadingProgressResource($progress))->toArray($request),
                ];
            })->values(),
            'comments_count' => BookComment::query()->where('book_id', $book->id)->visibleTo($user)->count(),
            'has_deep_dive' => DeepDiveReport::query()->where('book_id', $book->id)->where('locale', $locale)->where('status', DeepDiveStatus::Published)->exists(),
            'related_books' => BookResource::collection($this->relatedBooks($book, $locale))->resolve($request),
        ]]);
    }

    /**
     * The reader's progress on the loaded summaries, keyed by summary translation.
     *
     * @return Collection<int, ReadingProgress>
     */
    private function progressRecords(?User $user, Book $book): Collection
    {
        if ($user === null) {
            return new Collection;
        }

        return ReadingProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('summary_translation_id', $book->summaries->flatMap->translations->pluck('id'))
            ->get()
            ->keyBy('summary_translation_id');
    }

    /**
     * Record the first page of each catalog search so admins can see what readers look for.
     */
    private function logSearch(?string $search, ContentLocale $locale, int $page, int $resultsCount): void
    {
        $term = SearchLog::normalize($search);

        if ($term === null || $page !== 1) {
            return;
        }

        SearchLog::query()->create(['term' => $term, 'locale' => $locale->value, 'results_count' => $resultsCount]);
    }

    /**
     * Related books chosen automatically, in display order.
     *
     * @return Collection<int, Book>
     */
    private function relatedBooks(Book $book, ContentLocale $locale): Collection
    {
        $ids = $this->relatedBookFinder->ids($book, $locale);

        return $this->readableBooks->query($locale)
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Book $related): int|false => array_search($related->id, $ids, true))
            ->values();
    }
}
