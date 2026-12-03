<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Repositories\AnalyticsRepository;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    use ValidatesListFilters;

    public function __construct(private AnalyticsRepository $analytics) {}

    /**
     * Revenue over time and the sign-up to payment funnel.
     */
    public function overview(Request $request): Response
    {
        $period = $this->analytics->period($this->periodKey($request));

        return Inertia::render('admin/analytics/overview', [
            'period' => $period['key'],
            'granularity' => $period['granularity'],
            'periods' => $this->analytics->periodOptions(),
            'revenue' => Inertia::defer(fn (): array => $this->analytics->revenue($period)),
            'funnel' => Inertia::defer(fn (): array => $this->analytics->funnel($period)),
        ]);
    }

    /**
     * Reading, listening, saving, and discussion totals per book.
     */
    public function books(Request $request): Response
    {
        $filters = $this->listFilters($request, ['readers_count', 'completed_count', 'listeners_count', 'saves_count', 'comments_count']);

        $books = $this->analytics->bookStats($filters)->through(function (Book $book): array {
            $readers = (int) $book->getAttribute('readers_count');
            $completed = (int) $book->getAttribute('completed_count');

            return [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'status' => $book->status->value,
                'cover_url' => $book->cover_url,
                'readers_count' => $readers,
                'completed_count' => $completed,
                'completion_rate' => $readers === 0 ? null : round($completed / $readers * 100, 1),
                'listeners_count' => (int) $book->getAttribute('listeners_count'),
                'saves_count' => (int) $book->getAttribute('saves_count'),
                'comments_count' => (int) $book->getAttribute('comments_count'),
            ];
        });

        return Inertia::render('admin/analytics/books', ['books' => $books, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Popular search terms and searches that found nothing.
     */
    public function search(Request $request): Response
    {
        $period = $this->analytics->period($this->periodKey($request));

        return Inertia::render('admin/analytics/search', [
            'period' => $period['key'],
            'periods' => $this->analytics->periodOptions(),
            'searches' => Inertia::defer(fn (): array => $this->analytics->searches($period)),
        ]);
    }

    /**
     * Where readers use the app, by country, province, and regency or city.
     */
    public function locations(Request $request): Response
    {
        $validated = $request->validate(['country' => ['nullable', 'string', 'size:2', 'alpha']]);
        $country = isset($validated['country']) ? strtoupper($validated['country']) : null;

        return Inertia::render('admin/analytics/locations', [
            'locations' => Inertia::defer(fn (): array => $this->analytics->locations($country)),
        ]);
    }

    private function periodKey(Request $request): string
    {
        $validated = $request->validate(['period' => ['nullable', Rule::in(array_keys(AnalyticsRepository::PERIODS))]]);

        return $validated['period'] ?? AnalyticsRepository::DEFAULT_PERIOD;
    }
}
