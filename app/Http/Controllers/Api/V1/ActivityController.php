<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reading\RecordReadingActivityAction;
use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\Book;
use App\Models\ReadingActivity;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\Summary;
use App\Models\User;
use App\Services\ContentAccess;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use App\Services\ReaderClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What the reader did on which day.
 */
class ActivityController extends Controller
{
    private const int WEEK_DAYS = 7;

    private const int RECENT_LIMIT = 3;

    private const int TOP_BOOKS_LIMIT = 3;

    public function __construct(
        private ContentLocaleResolver $locales,
        private ReadableBooks $readableBooks,
        private ReaderClock $clock,
    ) {}

    /**
     * Add seconds of reading or listening to today.
     */
    public function store(Request $request, Book $book, Summary $summary, ContentAccess $access, RecordReadingActivityAction $record): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        $validated = $request->validate([
            'mode' => ['required', Rule::in(ReadingActivity::MODES)],
            'seconds' => ['required', 'integer', 'between:1,'.RecordReadingActivityAction::MAX_SECONDS],
            'chapter_id' => ['nullable', 'integer'],
            ...ReaderClock::rules(),
        ]);

        $locale = $this->locales->resolve($request);
        $user = $request->user();
        $translation = $summary->translations()->tap(fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale))->firstOrFail(['id', 'summary_id']);

        if ($validated['mode'] === ReadingActivity::LISTEN && ! $access->canReadFull($user, $book)) {
            throw ValidationException::withMessages(['mode' => __('Butuh membership untuk menyelesaikan ringkasan ini.')]);
        }

        $chapter = isset($validated['chapter_id'])
            ? $translation->chapters()->whereKey($validated['chapter_id'])->first(['summary_chapters.id', 'summary_chapters.summary_translation_id'])
            : null;

        if (isset($validated['chapter_id']) && ($chapter === null || ! $access->canUseChapter($user, $chapter))) {
            throw ValidationException::withMessages(['chapter_id' => __('Bab ini tidak bisa diakses.')]);
        }

        $counted = $record->handle($user, $translation, $validated['mode'], (int) $validated['seconds'], $chapter?->id, $this->clock->today($request));

        return response()->json(['data' => ['counted_seconds' => $counted]]);
    }

    /**
     * The history, latest first, with the total of every day on the page.
     */
    public function index(Request $request): JsonResponse
    {
        $locale = $this->locales->resolve($request);
        $user = $request->user();
        $page = $this->visible($user, $locale)->paginate(30);
        $items = $page->getCollection();
        $totals = $this->secondsPerDay($user, $items->map(fn (ReadingActivity $activity): string => $activity->activity_date->toDateString())->unique());

        return response()->json([
            'data' => $this->items($request, $user, $items),
            'totals' => (object) $totals->all(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * Everything read on one day.
     */
    public function day(Request $request): JsonResponse
    {
        $validated = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $user = $request->user();
        $items = $this->visible($user, $this->locales->resolve($request))->whereDate('activity_date', $validated['date'])->limit(50)->get();

        return response()->json(['data' => $this->items($request, $user, $items), 'total_seconds' => $this->secondsPerDay($user, collect([$validated['date']]))->sum()]);
    }

    /**
     * Seven days up to a date, compared with the seven days before.
     */
    public function week(Request $request): JsonResponse
    {
        $validated = $request->validate(['end' => ['nullable', 'date_format:Y-m-d'], ...ReaderClock::rules()]);
        $user = $request->user();
        $locale = $this->locales->resolve($request);
        $today = $this->clock->today($request);
        $end = isset($validated['end']) ? CarbonImmutable::parse($validated['end']) : $today;
        $start = $end->subDays(self::WEEK_DAYS - 1);
        $seconds = $this->secondsBetween($user, $start, $end);
        $total = (int) $seconds->sum();
        $streak = ReadingStreak::query()->where('user_id', $user->id)->first();

        return response()->json(['data' => [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'days' => array_map(fn (int $day): array => [
                'date' => $start->addDays($day)->toDateString(),
                'seconds' => (int) ($seconds[$start->addDays($day)->toDateString()] ?? 0),
            ], range(0, self::WEEK_DAYS - 1)),
            'total_seconds' => $total,
            'previous_total_seconds' => (int) $this->secondsBetween($user, $start->subDays(self::WEEK_DAYS), $start->subDay())->sum(),
            'average_seconds' => intdiv($total, self::WEEK_DAYS),
            'completed_count' => $this->completedCount($request, $user, $start, $end),
            'streak_days' => $streak === null ? 0 : $streak->currentDaysOn($today),
            'recent' => $this->items($request, $user, $this->visible($user, $locale)->limit(self::RECENT_LIMIT)->get()),
        ]]);
    }

    /**
     * A calendar month with the seconds of every active day.
     */
    public function month(Request $request): JsonResponse
    {
        $validated = $request->validate(['month' => ['nullable', 'date_format:Y-m'], ...ReaderClock::rules()]);
        $user = $request->user();
        $start = isset($validated['month']) ? CarbonImmutable::parse($validated['month'].'-01') : $this->clock->today($request)->startOfMonth();
        $end = $start->endOfMonth()->startOfDay();
        $seconds = $this->secondsBetween($user, $start, $end);

        return response()->json(['data' => [
            'month' => $start->format('Y-m'),
            'days' => (object) $seconds->all(),
            'days_in_month' => $start->daysInMonth,
            'total_seconds' => (int) $seconds->sum(),
            'active_days' => $seconds->filter()->count(),
            'completed_count' => $this->completedCount($request, $user, $start, $end),
            'top_books' => $this->topBooks($request, $user, $start, $end),
        ]]);
    }

    /**
     * Forget the whole history. Progress and the streak stay.
     */
    public function destroy(Request $request): JsonResponse
    {
        ReadingActivity::query()->where('user_id', $request->user()->id)->delete();

        return response()->json(['message' => __('Riwayat baca dihapus.')]);
    }

    /**
     * The member's activity on books that can still be opened, latest first.
     *
     * @return Builder<ReadingActivity>
     */
    private function visible(User $user, ContentLocale $locale): Builder
    {
        return ReadingActivity::query()
            ->where('user_id', $user->id)
            ->whereHas('translation', fn ($query) => $query
                ->when(! $this->readableBooks->isPreview(), fn ($query) => $query->where('status', 'published'))
                ->whereHas('summary.book', fn ($query) => $this->readableBooks->onlyPublished($query)))
            ->with([
                'chapter:id,position,title',
                'translation:id,summary_id,locale',
                'translation.summary:id,book_id,duration_minutes',
                'translation.summary.book' => fn ($query) => $query
                    ->select(['id', 'slug', 'title', 'category_id', 'sub_category_id', 'cover_image_path', 'rating', 'rating_count', 'is_featured', 'is_popular', 'tier', 'access_level'])
                    ->with($this->readableBooks->listRelations($locale)),
            ])
            ->orderByDesc('activity_date')
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id');
    }

    /**
     * @param  Collection<int, ReadingActivity>|SupportCollection<int, ReadingActivity>  $activities
     * @return array<int, array<string, mixed>>
     */
    private function items(Request $request, User $user, SupportCollection $activities): array
    {
        $progress = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('summary_translation_id', $activities->pluck('summary_translation_id')->unique())
            ->get(['summary_translation_id', 'progress_percent', 'completed_at'])
            ->keyBy('summary_translation_id');

        return $activities->map(function (ReadingActivity $activity) use ($progress, $request): array {
            $record = $progress->get($activity->summary_translation_id);

            return [
                'id' => $activity->id,
                'date' => $activity->activity_date->toDateString(),
                'mode' => $activity->mode,
                'seconds' => $activity->seconds,
                'last_activity_at' => $activity->last_activity_at->toIso8601String(),
                'chapter' => $activity->chapter === null ? null : ['position' => $activity->chapter->position, 'title' => $activity->chapter->title],
                'summary_id' => $activity->translation->summary_id,
                'duration_minutes' => $activity->translation->summary->duration_minutes,
                'percent' => $record === null ? 0 : $record->progress_percent,
                'is_completed' => $record?->completed_at !== null,
                'book' => (new BookResource($activity->translation->summary->book))->toArray($request),
            ];
        })->values()->all();
    }

    /**
     * @param  SupportCollection<int, string>  $dates
     * @return SupportCollection<string, int>
     */
    private function secondsPerDay(User $user, SupportCollection $dates): SupportCollection
    {
        return $this->grouped(ReadingActivity::query()->where('user_id', $user->id)->whereIn('activity_date', $dates->all()));
    }

    /**
     * @return SupportCollection<string, int>
     */
    private function secondsBetween(User $user, CarbonImmutable $start, CarbonImmutable $end): SupportCollection
    {
        return $this->grouped(ReadingActivity::query()->where('user_id', $user->id)->whereBetween('activity_date', [$start->toDateString(), $end->toDateString()]));
    }

    /**
     * @param  Builder<ReadingActivity>  $query
     * @return SupportCollection<string, int>
     */
    private function grouped(Builder $query): SupportCollection
    {
        return $query->toBase()
            ->selectRaw('activity_date, SUM(seconds) as total')
            ->groupBy('activity_date')
            ->pluck('total', 'activity_date')
            ->mapWithKeys(fn (mixed $total, string $date): array => [substr($date, 0, 10) => (int) $total]);
    }

    /**
     * Summaries finished between two of the reader's own days.
     */
    private function completedCount(Request $request, User $user, CarbonImmutable $start, CarbonImmutable $end): int
    {
        $timezone = $this->clock->timezone($request);

        return ReadingProgress::query()
            ->where('user_id', $user->id)
            ->whereBetween('completed_at', [
                CarbonImmutable::parse($start->toDateString(), $timezone)->setTimezone((string) config('app.timezone')),
                CarbonImmutable::parse($end->toDateString(), $timezone)->endOfDay()->setTimezone((string) config('app.timezone')),
            ])
            ->count();
    }

    /**
     * The books with the most time in a period, for the card the reader can share.
     *
     * @return array<int, array<string, mixed>>
     */
    private function topBooks(Request $request, User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $ids = ReadingActivity::query()
            ->join('summary_translations', 'summary_translations.id', '=', 'reading_activities.summary_translation_id')
            ->join('summaries', 'summaries.id', '=', 'summary_translations.summary_id')
            ->where('reading_activities.user_id', $user->id)
            ->whereBetween('activity_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('summaries.book_id')
            ->orderByRaw('SUM(reading_activities.seconds) DESC')
            ->orderBy('summaries.book_id')
            ->limit(self::TOP_BOOKS_LIMIT)
            ->pluck('summaries.book_id')
            ->all();

        return Book::query()
            ->select(['id', 'slug', 'title', 'category_id', 'sub_category_id', 'cover_image_path', 'rating', 'rating_count', 'is_featured', 'is_popular', 'tier', 'access_level'])
            ->whereKey($ids)
            ->tap(fn ($query) => $this->readableBooks->onlyPublished($query))
            ->with($this->readableBooks->listRelations($this->locales->resolve($request)))
            ->get()
            ->sortBy(fn (Book $book): int => (int) array_search($book->id, $ids, true))
            ->map(fn (Book $book): array => (new BookResource($book))->toArray($request))
            ->values()
            ->all();
    }
}
