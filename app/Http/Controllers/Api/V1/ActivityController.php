<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reading\RecordReadingActivityAction;
use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\Book;
use App\Models\Category;
use App\Models\ReadingActivity;
use App\Models\ReadingHour;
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

    private const int HABIT_DAYS = 30;

    private const int HABIT_TOPICS_LIMIT = 4;

    private const int PEAK_WINDOW_HOURS = 2;

    /**
     * The first hour of each part of the day. Night wraps past midnight, up to the first hour of the morning.
     *
     * @var array<string, int>
     */
    private const array PARTS_OF_DAY = ['morning' => 5, 'afternoon' => 11, 'evening' => 15, 'night' => 19];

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
     * The last thirty days: what the reader reads about and at which hours of their own day.
     */
    public function habits(Request $request): JsonResponse
    {
        $request->validate(ReaderClock::rules());
        $user = $request->user();
        $end = $this->clock->today($request);
        $start = $end->subDays(self::HABIT_DAYS - 1);
        $hourSeconds = $this->secondsPerHourOfDay($user, $start, $this->clock->timezone($request));
        $peakStart = $this->peakStart($hourSeconds);

        return response()->json(['data' => [
            'days' => self::HABIT_DAYS,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'total_minutes' => $this->minutes((int) $this->secondsBetween($user, $start, $end)->sum()),
            'topics' => $this->topics($user, $start, $end, $this->locales->resolve($request)),
            'hours' => array_values(array_map(fn (int $seconds): int => $this->minutes($seconds), $hourSeconds)),
            'peak_hours' => $peakStart === null ? null : ['start' => $peakStart, 'end' => ($peakStart + self::PEAK_WINDOW_HOURS) % 24],
            'part_of_day' => $this->partOfDay($hourSeconds),
        ]]);
    }

    /**
     * Forget the whole history. Progress and the streak stay.
     */
    public function destroy(Request $request): JsonResponse
    {
        ReadingActivity::query()->where('user_id', $request->user()->id)->delete();
        ReadingHour::query()->where('user_id', $request->user()->id)->delete();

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
     * The categories with the most time in a period, the rest together as one "other" topic.
     * Shares are whole percents that add up to 100.
     *
     * @return list<array{id: int|null, name: string, minutes: int, share: int, is_other: bool}>
     */
    private function topics(User $user, CarbonImmutable $start, CarbonImmutable $end, ContentLocale $locale): array
    {
        $secondsPerCategory = ReadingActivity::query()
            ->join('summary_translations', 'summary_translations.id', '=', 'reading_activities.summary_translation_id')
            ->join('summaries', 'summaries.id', '=', 'summary_translations.summary_id')
            ->join('books', 'books.id', '=', 'summaries.book_id')
            ->where('reading_activities.user_id', $user->id)
            ->whereBetween('activity_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('books.category_id')
            ->orderByRaw('SUM(reading_activities.seconds) DESC')
            ->orderBy('books.category_id')
            ->toBase()
            ->selectRaw('books.category_id, SUM(reading_activities.seconds) as total')
            ->pluck('total', 'category_id')
            ->map(fn (mixed $total): int => (int) $total)
            ->filter();

        $top = $secondsPerCategory->take(self::HABIT_TOPICS_LIMIT);
        $otherSeconds = (int) $secondsPerCategory->slice(self::HABIT_TOPICS_LIMIT)->sum();
        $names = Category::query()
            ->whereKey($top->keys()->all())
            ->with(['translations' => fn ($query) => $query->select(['id', 'category_id', 'locale', 'name'])->where('locale', $locale)])
            ->get(['id', 'name'])
            ->mapWithKeys(fn (Category $category): array => [$category->id => $category->translations->first()->name ?? $category->name]);

        /** @var list<array{id: int|null, name: string, seconds: int, is_other: bool}> $buckets */
        $buckets = [];

        foreach ($top as $categoryId => $seconds) {
            $buckets[] = ['id' => (int) $categoryId, 'name' => (string) $names->get($categoryId, ''), 'seconds' => $seconds, 'is_other' => false];
        }

        if ($otherSeconds > 0) {
            $buckets[] = ['id' => null, 'name' => (string) __('Lainnya'), 'seconds' => $otherSeconds, 'is_other' => true];
        }

        $shares = $this->wholePercents(array_column($buckets, 'seconds'));

        return array_map(fn (array $bucket, int $share): array => [
            'id' => $bucket['id'],
            'name' => $bucket['name'],
            'minutes' => $this->minutes($bucket['seconds']),
            'share' => $share,
            'is_other' => $bucket['is_other'],
        ], $buckets, $shares);
    }

    /**
     * Seconds for each hour of the reader's day, from midnight of the first day until now.
     *
     * @return array<int, int> Keyed by the hours 0 to 23.
     */
    private function secondsPerHourOfDay(User $user, CarbonImmutable $start, string $timezone): array
    {
        $seconds = array_fill(0, 24, 0);
        $from = CarbonImmutable::parse($start->toDateString(), $timezone)->setTimezone((string) config('app.timezone'))->startOfHour();

        ReadingHour::query()
            ->where('user_id', $user->id)
            ->where('hour_start', '>=', $from)
            ->get(['hour_start', 'seconds'])
            ->each(function (ReadingHour $hour) use (&$seconds, $timezone): void {
                $seconds[$hour->hour_start->setTimezone($timezone)->hour] += $hour->seconds;
            });

        return $seconds;
    }

    /**
     * The first hour of the busiest two hours in a row, which may run past midnight. On a tie the window
     * that starts with the busier hour wins, so time within one hour starts at that hour, then the earliest.
     *
     * @param  array<int, int>  $hourSeconds
     */
    private function peakStart(array $hourSeconds): ?int
    {
        $peakStart = null;
        $peakSeconds = 0;

        foreach (range(0, 23) as $hour) {
            $windowSeconds = 0;

            foreach (range(0, self::PEAK_WINDOW_HOURS - 1) as $offset) {
                $windowSeconds += $hourSeconds[($hour + $offset) % 24];
            }

            $isBusier = $windowSeconds > $peakSeconds
                || ($windowSeconds === $peakSeconds && $peakStart !== null && $hourSeconds[$hour] > $hourSeconds[$peakStart]);

            if ($isBusier) {
                $peakStart = $hour;
                $peakSeconds = $windowSeconds;
            }
        }

        return $peakStart;
    }

    /**
     * The part of the day with the most time. The earlier part wins a tie.
     *
     * @param  array<int, int>  $hourSeconds
     */
    private function partOfDay(array $hourSeconds): ?string
    {
        $totals = array_fill_keys(array_keys(self::PARTS_OF_DAY), 0);

        foreach ($hourSeconds as $hour => $seconds) {
            $part = 'night';

            foreach (self::PARTS_OF_DAY as $name => $firstHour) {
                if ($hour >= $firstHour) {
                    $part = $name;
                }
            }

            $totals[$part] += $seconds;
        }

        $busiest = max($totals);

        return $busiest === 0 ? null : (string) array_search($busiest, $totals, true);
    }

    /**
     * Whole percents that add up to 100, giving the leftover points to the largest remainders.
     *
     * @param  list<int>  $values
     * @return list<int>
     */
    private function wholePercents(array $values): array
    {
        $total = array_sum($values);

        if ($total === 0) {
            return array_map(fn (): int => 0, $values);
        }

        $percents = array_map(fn (int $value): int => intdiv($value * 100, $total), $values);
        $remainders = array_map(fn (int $value): int => ($value * 100) % $total, $values);
        arsort($remainders);
        $roundedUp = array_slice(array_keys($remainders), 0, 100 - array_sum($percents));

        return array_map(fn (int $percent, int $index): int => in_array($index, $roundedUp, true) ? $percent + 1 : $percent, $percents, array_keys($percents));
    }

    private function minutes(int $seconds): int
    {
        return (int) round($seconds / 60);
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
