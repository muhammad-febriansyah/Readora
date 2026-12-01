<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reading\RecordReadingProgressAction;
use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Http\Resources\V1\ReadingProgressResource;
use App\Models\Book;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\SavedBook;
use App\Models\Summary;
use App\Services\ContentAccess;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use App\Services\ReaderClock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class ReadingController extends Controller
{
    public function __construct(private ReadableBooks $readableBooks, private ReaderClock $clock) {}

    /**
     * Save reading or listening progress for a summary.
     */
    public function updateProgress(Request $request, Book $book, Summary $summary, ContentLocaleResolver $locales, ContentAccess $access, RecordReadingProgressAction $record): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        $validated = $request->validate([
            'chapter_id' => ['nullable', 'integer'],
            'audio_second' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'percent' => ['nullable', 'integer', 'between:0,100'],
            'is_completed' => ['nullable', 'boolean'],
            ...ReaderClock::rules(),
        ]);

        $locale = $locales->resolve($request);
        $translation = $summary->translations()->tap(fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale))->firstOrFail(['id', 'summary_id']);
        $canReadFull = $access->canReadFull($request->user(), $book);

        if (! $canReadFull && (($validated['is_completed'] ?? false) || ($validated['audio_second'] ?? 0) > 0)) {
            throw ValidationException::withMessages(['summary' => __('Butuh membership untuk menyelesaikan ringkasan ini.')]);
        }

        if (isset($validated['chapter_id'])) {
            $chapter = $translation->chapters()->whereKey($validated['chapter_id'])->first(['summary_chapters.id', 'summary_chapters.summary_translation_id']);

            if ($chapter === null || ! $access->canUseChapter($request->user(), $chapter)) {
                throw ValidationException::withMessages(['chapter_id' => __('Bab ini tidak bisa diakses.')]);
            }
        }

        $progress = $record->handle($request->user(), $translation, [...$validated, 'timezone' => $this->clock->timezone($request)]);

        return response()->json(['data' => (new ReadingProgressResource($progress))->toArray($request)]);
    }

    /**
     * Summaries the member can continue.
     */
    public function continueReading(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $records = $this->readableProgress($request, $locales->resolve($request))
            ->whereNull('completed_at')
            ->latest('last_read_at')
            ->limit(20)
            ->get();

        return response()->json(['data' => $records->map(fn (ReadingProgress $progress): array => $this->libraryItem($progress, $request))->values()]);
    }

    /**
     * Summaries the member has finished, latest first.
     */
    public function completed(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $records = $this->readableProgress($request, $locales->resolve($request))
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $records->getCollection()->map(fn (ReadingProgress $progress): array => $this->libraryItem($progress, $request))->values(),
            'meta' => ['current_page' => $records->currentPage(), 'last_page' => $records->lastPage(), 'total' => $records->total()],
        ]);
    }

    /**
     * The member's saved books.
     */
    public function savedBooks(Request $request, ContentLocaleResolver $locales): AnonymousResourceCollection
    {
        $locale = $locales->resolve($request);

        $savedBooks = Book::query()
            ->select(['books.id', 'slug', 'title', 'category_id', 'sub_category_id', 'cover_image_path', 'rating', 'rating_count', 'is_featured', 'is_popular', 'tier', 'access_level'])
            ->join('saved_books', 'saved_books.book_id', '=', 'books.id')
            ->where('saved_books.user_id', $request->user()->id)
            ->tap(fn ($query) => $this->readableBooks->onlyPublished($query))
            ->with($this->bookRelations($locale))
            ->orderByDesc('saved_books.created_at')
            ->paginate(20);

        return BookResource::collection($savedBooks);
    }

    /**
     * Save a published book.
     */
    public function saveBook(Request $request, Book $book): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        SavedBook::query()->firstOrCreate(['user_id' => $request->user()->id, 'book_id' => $book->id]);

        return response()->json(['data' => ['is_saved' => true]]);
    }

    /**
     * Remove a saved book.
     */
    public function unsaveBook(Request $request, Book $book): JsonResponse
    {
        SavedBook::query()->where('user_id', $request->user()->id)->where('book_id', $book->id)->delete();

        return response()->json(['data' => ['is_saved' => false]]);
    }

    /**
     * The member's reading streak.
     */
    public function streak(Request $request): JsonResponse
    {
        $request->validate(ReaderClock::rules());
        $streak = ReadingStreak::query()->where('user_id', $request->user()->id)->first();
        $today = $this->clock->today($request);

        return response()->json(['data' => [
            'current_days' => $streak === null ? 0 : $streak->currentDaysOn($today),
            'longest_days' => $streak->longest_days ?? 0,
            'last_activity_on' => $streak?->last_activity_on?->toDateString(),
            'is_done_today' => $streak?->last_activity_on?->toDateString() === $today->toDateString(),
        ]]);
    }

    /**
     * The member's progress on summaries that are still published.
     *
     * @return Builder<ReadingProgress>
     */
    private function readableProgress(Request $request, ContentLocale $locale): Builder
    {
        return ReadingProgress::query()
            ->where('user_id', $request->user()->id)
            ->whereHas('translation', fn ($query) => $query
                ->when(! $this->readableBooks->isPreview(), fn ($query) => $query->where('status', SummaryStatus::Published))
                ->whereHas('summary.book', fn ($query) => $this->readableBooks->onlyPublished($query)))
            ->with([
                'translation:id,summary_id,locale',
                'translation.summary:id,book_id,duration_minutes',
                'translation.summary.book' => fn ($query) => $query->select(['id', 'slug', 'title', 'category_id', 'sub_category_id', 'cover_image_path', 'rating', 'rating_count', 'is_featured', 'is_popular', 'tier', 'access_level'])
                    ->with($this->bookRelations($locale)),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function libraryItem(ReadingProgress $progress, Request $request): array
    {
        return [
            ...(new ReadingProgressResource($progress))->toArray($request),
            'duration_minutes' => $progress->translation->summary->duration_minutes,
            'locale' => $progress->translation->locale->value,
            'summary_id' => $progress->translation->summary_id,
            'book' => (new BookResource($progress->translation->summary->book))->toArray($request),
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function bookRelations(ContentLocale $locale): array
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
