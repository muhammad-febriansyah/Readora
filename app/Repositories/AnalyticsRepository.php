<?php

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\SavedBook;
use App\Models\SearchLog;
use App\Models\User;
use App\Models\UserLocation;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class AnalyticsRepository
{
    /**
     * Selectable reporting periods.
     *
     * @var array<string, array{label: string, days?: int, months?: int}>
     */
    public const array PERIODS = [
        '7d' => ['label' => '7 hari', 'days' => 7],
        '30d' => ['label' => '30 hari', 'days' => 30],
        '90d' => ['label' => '90 hari', 'days' => 90],
        '12m' => ['label' => '12 bulan', 'months' => 12],
    ];

    public const string DEFAULT_PERIOD = '30d';

    private const int TOP_SEARCH_TERMS = 20;

    /**
     * Most regencies and cities listed on the locations page.
     */
    private const int TOP_CITIES = 50;

    /**
     * Period reports stay fresh for two minutes, then are served stale for up to ten while they refresh.
     */
    private const array REPORT_TTL = [120, 600];

    /**
     * The start, end, and bucket size of a period, ending today.
     *
     * @return array{key: string, start: CarbonImmutable, end: CarbonImmutable, granularity: 'day'|'month'}
     */
    public function period(string $key): array
    {
        $definition = self::PERIODS[$key] ?? self::PERIODS[self::DEFAULT_PERIOD];
        $key = array_key_exists($key, self::PERIODS) ? $key : self::DEFAULT_PERIOD;
        $end = CarbonImmutable::now()->endOfDay();

        if (isset($definition['months'])) {
            return ['key' => $key, 'start' => $end->subMonthsNoOverflow($definition['months'] - 1)->startOfMonth(), 'end' => $end, 'granularity' => 'month'];
        }

        return ['key' => $key, 'start' => $end->subDays($definition['days'] - 1)->startOfDay(), 'end' => $end, 'granularity' => 'day'];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function periodOptions(): array
    {
        return collect(self::PERIODS)->map(fn (array $period, string $key): array => ['value' => $key, 'label' => $period['label']])->values()->all();
    }

    /**
     * Paid revenue per day or month, with totals and the change from the previous period of the same length.
     *
     * @param  array{start: CarbonImmutable, end: CarbonImmutable, granularity: 'day'|'month'}  $period
     * @return array{series: list<array{date: string, revenue: int, orders: int}>, total: int, orders: int, average_order: int, previous_total: int, change_percent: float|null}
     */
    public function revenue(array $period): array
    {
        return $this->rememberForPeriod('revenue', $period, fn (): array => $this->calculateRevenue($period));
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable, granularity: 'day'|'month'}  $period
     * @return array{series: list<array{date: string, revenue: int, orders: int}>, total: int, orders: int, average_order: int, previous_total: int, change_percent: float|null}
     */
    private function calculateRevenue(array $period): array
    {
        $daily = Order::query()
            ->where('status', OrderStatus::Paid)
            ->whereBetween('paid_at', [$period['start'], $period['end']])
            ->selectRaw('DATE(paid_at) as day, SUM(total) as revenue, COUNT(*) as orders')
            ->groupBy('day')
            ->get()
            ->mapWithKeys(fn (Order $row): array => [(string) $row->getAttribute('day') => ['revenue' => (int) $row->getAttribute('revenue'), 'orders' => (int) $row->getAttribute('orders')]]);

        $series = [];
        $format = $period['granularity'] === 'month' ? 'Y-m' : 'Y-m-d';

        for ($cursor = $period['start']; $cursor->lessThanOrEqualTo($period['end']); $cursor = $cursor->addDay()) {
            $bucket = $cursor->format($format);
            $day = $daily->get($cursor->toDateString(), ['revenue' => 0, 'orders' => 0]);
            $series[$bucket] ??= ['date' => $bucket, 'revenue' => 0, 'orders' => 0];
            $series[$bucket]['revenue'] += $day['revenue'];
            $series[$bucket]['orders'] += $day['orders'];
        }

        $total = (int) array_sum(array_column($series, 'revenue'));
        $orders = (int) array_sum(array_column($series, 'orders'));
        $length = $period['start']->diffInSeconds($period['end']);
        $previousTotal = (int) Order::query()
            ->where('status', OrderStatus::Paid)
            ->whereBetween('paid_at', [$period['start']->subSeconds((int) $length + 1), $period['start']->subSecond()])
            ->sum('total');

        return [
            'series' => array_values($series),
            'total' => $total,
            'orders' => $orders,
            'average_order' => $orders === 0 ? 0 : intdiv($total, $orders),
            'previous_total' => $previousTotal,
            'change_percent' => $previousTotal === 0 ? null : round(($total - $previousTotal) / $previousTotal * 100, 1),
        ];
    }

    /**
     * Readers who signed up in the period, and how many of them went on to create and pay for an order.
     *
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $period
     * @return array{registered: int, ordered: int, paid: int}
     */
    public function funnel(array $period): array
    {
        return $this->rememberForPeriod('funnel', $period, fn (): array => $this->calculateFunnel($period));
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $period
     * @return array{registered: int, ordered: int, paid: int}
     */
    private function calculateFunnel(array $period): array
    {
        $cohort = fn (): Builder => User::query()
            ->where('role', UserRole::User)
            ->whereBetween('created_at', [$period['start'], $period['end']]);

        return [
            'registered' => $cohort()->count(),
            'ordered' => $cohort()->whereHas('orders')->count(),
            'paid' => $cohort()->whereHas('orders', fn (Builder $query) => $query->where('status', OrderStatus::Paid))->count(),
        ];
    }

    /**
     * Reading, listening, saving, and discussion totals per book.
     *
     * @param  array{search: string|null, sort: string|null, direction: string, per_page: int}  $filters
     * @return LengthAwarePaginator<int, Book>
     */
    public function bookStats(array $filters): LengthAwarePaginator
    {
        $progress = ReadingProgress::query()
            ->join('summary_translations', 'summary_translations.id', '=', 'reading_progress.summary_translation_id')
            ->join('summaries', 'summaries.id', '=', 'summary_translations.summary_id')
            ->groupBy('summaries.book_id')
            ->select('summaries.book_id')
            ->selectRaw('COUNT(DISTINCT reading_progress.user_id) as readers_count')
            ->selectRaw('COUNT(DISTINCT CASE WHEN reading_progress.completed_at IS NOT NULL THEN reading_progress.user_id END) as completed_count')
            ->selectRaw('COUNT(DISTINCT CASE WHEN reading_progress.last_audio_second > 0 THEN reading_progress.user_id END) as listeners_count');
        $saves = SavedBook::query()->groupBy('book_id')->select('book_id')->selectRaw('COUNT(*) as saves_count');
        $comments = BookComment::query()->where('is_hidden', false)->groupBy('book_id')->select('book_id')->selectRaw('COUNT(*) as comments_count');

        return Book::query()
            ->leftJoinSub($progress, 'progress', 'progress.book_id', '=', 'books.id')
            ->leftJoinSub($saves, 'saves', 'saves.book_id', '=', 'books.id')
            ->leftJoinSub($comments, 'comments', 'comments.book_id', '=', 'books.id')
            ->select(['books.id', 'books.title', 'books.author', 'books.status', 'books.cover_image_path'])
            ->selectRaw('COALESCE(progress.readers_count, 0) as readers_count')
            ->selectRaw('COALESCE(progress.completed_count, 0) as completed_count')
            ->selectRaw('COALESCE(progress.listeners_count, 0) as listeners_count')
            ->selectRaw('COALESCE(saves.saves_count, 0) as saves_count')
            ->selectRaw('COALESCE(comments.comments_count, 0) as comments_count')
            ->when($filters['search'], fn (Builder $query, string $search) => $query->where(fn (Builder $query) => $query
                ->whereLike('books.title', '%'.addcslashes($search, '%_\\').'%')
                ->orWhereLike('books.author', '%'.addcslashes($search, '%_\\').'%')))
            ->orderBy($filters['sort'] ?? 'readers_count', $filters['sort'] === null ? 'desc' : $filters['direction'])
            ->orderBy('books.id')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    /**
     * The most searched terms and the terms that never returned a book in the period.
     *
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $period
     * @return array{total: int, zero_results: int, top: list<array{term: string, searches: int, results: int}>, missing: list<array{term: string, searches: int, last_searched_at: string|null}>}
     */
    public function searches(array $period): array
    {
        return $this->rememberForPeriod('searches', $period, fn (): array => $this->calculateSearches($period));
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $period
     * @return array{total: int, zero_results: int, top: list<array{term: string, searches: int, results: int}>, missing: list<array{term: string, searches: int, last_searched_at: string|null}>}
     */
    private function calculateSearches(array $period): array
    {
        $inPeriod = fn (): Builder => SearchLog::query()->whereBetween('created_at', [$period['start'], $period['end']]);

        $top = $inPeriod()
            ->select('term')
            ->selectRaw('COUNT(*) as searches, MAX(results_count) as results')
            ->groupBy('term')
            ->orderByDesc('searches')
            ->orderBy('term')
            ->limit(self::TOP_SEARCH_TERMS)
            ->get()
            ->map(fn (SearchLog $row): array => ['term' => $row->term, 'searches' => (int) $row->getAttribute('searches'), 'results' => (int) $row->getAttribute('results')])
            ->all();

        $missing = $inPeriod()
            ->select('term')
            ->selectRaw('COUNT(*) as searches, MAX(created_at) as last_searched_at')
            ->groupBy('term')
            ->havingRaw('MAX(results_count) = 0')
            ->orderByDesc('searches')
            ->orderBy('term')
            ->limit(self::TOP_SEARCH_TERMS)
            ->get()
            ->map(fn (SearchLog $row): array => [
                'term' => $row->term,
                'searches' => (int) $row->getAttribute('searches'),
                'last_searched_at' => $row->getAttribute('last_searched_at') === null ? null : CarbonImmutable::parse((string) $row->getAttribute('last_searched_at'))->toIso8601String(),
            ])
            ->all();

        return [
            'total' => $inPeriod()->count(),
            'zero_results' => $inPeriod()->where('results_count', 0)->count(),
            'top' => $top,
            'missing' => $missing,
        ];
    }

    /**
     * Cache a period report. The key holds the period's dates, so a new day starts a new report.
     *
     * @template TValue
     *
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $period
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    private function rememberForPeriod(string $report, array $period, Closure $callback): mixed
    {
        return Cache::flexible("analytics:{$report}:{$period['start']->toDateString()}:{$period['end']->toDateString()}", self::REPORT_TTL, $callback);
    }

    /**
     * Where readers use the app: countries, then the provinces and regencies or cities of one
     * country, from the place names their phones sent after they allowed location.
     *
     * @return array{readers: int, located: int, country: string|null, countries: list<array{code: string|null, name: string, readers: int}>, provinces: list<array{name: string, readers: int}>, cities: list<array{city: string, province: string|null, readers: int, updated_at: string|null}>}
     */
    public function locations(?string $countryCode): array
    {
        $readers = User::query()->where('role', UserRole::User)->count();
        $located = UserLocation::query()->count();

        $countries = UserLocation::query()
            ->selectRaw('country_code, MAX(country) as name, COUNT(*) as readers')
            ->groupBy('country_code')
            ->orderByDesc('readers')
            ->get()
            ->map(fn (UserLocation $row): array => [
                'code' => $row->country_code,
                'name' => (string) ($row->getAttribute('name') ?? __('Tidak diketahui')),
                'readers' => (int) $row->getAttribute('readers'),
            ])
            ->all();

        // Without a choice, show the country with the most readers.
        $country = $countryCode !== null && collect($countries)->contains('code', $countryCode)
            ? $countryCode
            : ($countries[0]['code'] ?? null);

        $inCountry = fn (): Builder => UserLocation::query()->when(
            $country === null,
            fn (Builder $query) => $query->whereNull('country_code'),
            fn (Builder $query) => $query->where('country_code', $country),
        );

        $provinces = $inCountry()
            ->selectRaw('province, COUNT(*) as readers')
            ->groupBy('province')
            ->orderByDesc('readers')
            ->orderBy('province')
            ->get()
            ->map(fn (UserLocation $row): array => ['name' => $row->province ?? __('Tidak diketahui'), 'readers' => (int) $row->getAttribute('readers')])
            ->all();

        $cities = $inCountry()
            ->whereNotNull('city')
            ->selectRaw('city, province, COUNT(*) as readers, MAX(updated_at) as last_updated_at')
            ->groupBy('city', 'province')
            ->orderByDesc('readers')
            ->orderBy('city')
            ->limit(self::TOP_CITIES)
            ->get()
            ->map(fn (UserLocation $row): array => [
                'city' => (string) $row->city,
                'province' => $row->province,
                'readers' => (int) $row->getAttribute('readers'),
                'updated_at' => $row->getAttribute('last_updated_at') === null ? null : CarbonImmutable::parse((string) $row->getAttribute('last_updated_at'))->toIso8601String(),
            ])
            ->all();

        return [
            'readers' => $readers,
            'located' => $located,
            'country' => $country,
            'countries' => array_values($countries),
            'provinces' => array_values($provinces),
            'cities' => array_values($cities),
        ];
    }
}
