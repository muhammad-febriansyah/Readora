<?php

namespace App\Http\Controllers;

use App\Enums\AudioStatus;
use App\Enums\BookStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\SummaryStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Membership;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\RefundRequest;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\CatalogCache;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Sales and reader counts may lag by a minute; any catalog change refreshes the overview at once.
     */
    private const array OVERVIEW_TTL = [60, 300];

    /**
     * Show the dashboard, with content statistics for admins only.
     */
    public function __invoke(Request $request, SettingRepository $settings, CatalogCache $catalogCache): Response
    {
        return Inertia::render('dashboard', [
            'overview' => $request->user()->isAdmin()
                ? Inertia::defer(fn (): array => $catalogCache->remember('dashboard-overview', fn (): array => $this->overview($settings), self::OVERVIEW_TTL))
                : null,
        ]);
    }

    /**
     * @return array{
     *     books: array{total: int, published: int, draft: int},
     *     summaries: array{published: int, draft: int},
     *     voice: array{ready: int, failed: int, stale: int, is_configured: bool},
     *     users: int,
     *     recent_books: list<array{id: int, title: string, author: ?string, cover_url: ?string, status: string, updated_at: ?string}>,
     * }
     */
    private function overview(SettingRepository $settings): array
    {
        $bookCounts = $this->countByStatus(Book::query());
        $summaryCounts = $this->countByStatus(SummaryTranslation::query());
        $audioCounts = $this->countByStatus(SummaryAudio::query());

        $publishedBooks = $this->statusCount($bookCounts, BookStatus::Published);
        $draftBooks = $this->statusCount($bookCounts, BookStatus::Draft);

        return [
            'books' => [
                'total' => $publishedBooks + $draftBooks,
                'published' => $publishedBooks,
                'draft' => $draftBooks,
            ],
            'summaries' => [
                'published' => $this->statusCount($summaryCounts, SummaryStatus::Published),
                'draft' => $this->statusCount($summaryCounts, SummaryStatus::Draft),
            ],
            'voice' => [
                'ready' => $this->statusCount($audioCounts, AudioStatus::Ready),
                'failed' => $this->statusCount($audioCounts, AudioStatus::Failed),
                'stale' => $this->statusCount($audioCounts, AudioStatus::Stale),
                'is_configured' => $settings->isVoiceConfigured(),
            ],
            'users' => User::query()->where('role', UserRole::User)->count(),
            'sales' => [
                'revenue' => (int) Order::query()->where('status', OrderStatus::Paid)->sum('total'),
                'paid_orders' => Order::query()->where('status', OrderStatus::Paid)->count(),
                'active_members' => Membership::query()->currentlyActive()->distinct()->count('user_id'),
                'pending_refunds' => RefundRequest::query()->where('status', RefundStatus::Pending)->count(),
            ],
            'active_readers_7d' => ReadingProgress::query()->where('last_read_at', '>=', now()->subDays(7))->distinct()->count('user_id'),
            'popular_books' => $this->popularBooks(),
            'recent_books' => Book::query()
                ->latest('updated_at')
                ->latest('id')
                ->limit(5)
                ->get(['id', 'title', 'author', 'cover_image_path', 'status', 'updated_at'])
                ->map(fn (Book $book): array => [
                    'id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author,
                    'cover_url' => $book->cover_url,
                    'status' => $book->status->value,
                    'updated_at' => $book->updated_at?->toIso8601String(),
                ])
                ->all(),
        ];
    }

    /**
     * Books with the most distinct readers in the last 30 days.
     *
     * @return list<array{id: int, title: string, readers: int}>
     */
    private function popularBooks(): array
    {
        return DB::table('reading_progress')
            ->join('summary_translations', 'summary_translations.id', '=', 'reading_progress.summary_translation_id')
            ->join('summaries', 'summaries.id', '=', 'summary_translations.summary_id')
            ->join('books', 'books.id', '=', 'summaries.book_id')
            ->where('reading_progress.last_read_at', '>=', now()->subDays(30))
            ->groupBy('books.id', 'books.title')
            ->orderByDesc('readers')
            ->orderBy('books.title')
            ->limit(5)
            ->get(['books.id', 'books.title', DB::raw('count(distinct reading_progress.user_id) as readers')])
            ->map(fn (object $book): array => ['id' => (int) $book->id, 'title' => $book->title, 'readers' => (int) $book->readers])
            ->all();
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return array<string, int>
     */
    private function countByStatus(Builder $query): array
    {
        return $query->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    /**
     * @param  array<string, int>  $counts
     */
    private function statusCount(array $counts, BackedEnum $status): int
    {
        return $counts[$status->value] ?? 0;
    }
}
