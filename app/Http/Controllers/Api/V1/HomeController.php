<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookAccessLevel;
use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\BookResource;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\Book;
use App\Models\MembershipPlan;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\Summary;
use App\Models\User;
use App\Services\ContentLocaleResolver;
use App\Services\CoverColor;
use App\Services\ReadableBooks;
use App\Services\ReaderClock;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;

/**
 * Everything the home page of the app shows, in one request.
 */
class HomeController extends Controller
{
    private const int FEATURED_LIMIT = 8;

    private const int CONTINUE_LIMIT = 3;

    private const int ROWS_LIMIT = 3;

    private const int ROW_BOOKS_LIMIT = 10;

    public function __construct(
        private ContentLocaleResolver $locales,
        private ReadableBooks $readableBooks,
        private CoverColor $coverColor,
        private ReaderClock $clock,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(ReaderClock::rules());
        $user = $request->user();
        $locale = $this->locales->resolve($request);
        $categoryIds = array_values($user->interests()->orderBy('user_interests.created_at')->orderBy('categories.id')->pluck('categories.id')->all());
        $isEntitled = $user->isAdmin() || $user->hasActiveMembership();

        $featured = $this->readableBooks->recommendedFor($user, $locale, $categoryIds, self::FEATURED_LIMIT);
        $rows = $this->rows($user, $locale, $categoryIds);
        $shownIds = $rows->flatten(1)->concat($featured)->pluck('id');
        $popular = $this->moreBooks($user, $locale, $shownIds, 'is_popular', 'rating_count');
        $newest = $this->moreBooks($user, $locale, $shownIds->concat($popular->modelKeys()), 'created_at');

        return response()->json(['data' => [
            'has_interests' => $categoryIds !== [],
            'unread_notifications' => $this->unreadNotifications($user),
            'featured' => $this->featured($request, $featured, $locale, $isEntitled),
            'continue' => $this->continueReading($request, $user, $locale),
            'streak' => $this->streak($request, $user),
            'banners' => $this->banners($locale),
            'rows' => $rows->map(fn (Collection $books): array => [
                'category' => (new BookResource($books->firstOrFail()))->toArray($request)['category'],
                'books' => $this->bookList($request, $books),
            ])->all(),
            'popular' => $this->bookList($request, $popular),
            'newest' => $this->bookList($request, $newest),
            'membership_offer' => $this->membershipOffer($isEntitled),
        ], 'locale' => $locale->value]);
    }

    /**
     * Announcements since the member joined that were not opened yet.
     */
    private function unreadNotifications(User $user): int
    {
        return Announcement::query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('published_at', '>=', $user->created_at)
            ->whereDoesntHave('readers', fn ($query) => $query->where('users.id', $user->id))
            ->count();
    }

    /**
     * @param  Collection<int, Book>  $books
     * @return array<int, array<string, mixed>>
     */
    private function featured(Request $request, Collection $books, ContentLocale $locale, bool $isEntitled): array
    {
        $books->load([
            'summaries' => fn ($query) => $query->select(['id', 'book_id', 'duration_minutes'])
                ->whereHas('translations', fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale))
                ->orderBy('duration_minutes'),
            'summaries.translations' => fn ($query) => $query->select(['id', 'summary_id', 'locale', 'status'])
                ->tap(fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale)),
            'summaries.translations.audio:id,summary_translation_id,status,file_path',
        ]);

        return $books->map(fn (Book $book): array => [
            ...(new BookResource($book))->toArray($request),
            'cover_color' => $this->coverColor->of($book->cover_image_path),
            'can_read_full' => $isEntitled || $book->access_level === BookAccessLevel::Free,
            'summaries' => $book->summaries->map(fn (Summary $summary): array => [
                'id' => $summary->id,
                'duration_minutes' => $summary->duration_minutes,
                'has_audio' => $this->readableBooks->isPlayable($summary->translations->first()?->audio),
            ])->values(),
        ])->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function continueReading(Request $request, User $user, ContentLocale $locale): array
    {
        $books = $this->readableBooks->query($locale)->select('id');

        return ReadingProgress::query()
            ->where('user_id', $user->id)
            ->whereNull('completed_at')
            ->whereHas('translation', fn ($query) => $query
                ->tap(fn ($query) => $this->readableBooks->onlyOpenTranslations($query, $locale))
                ->whereHas('summary', fn ($query) => $query->whereIn('book_id', $books)))
            ->with([
                'translation:id,summary_id,locale',
                'translation.summary:id,book_id,duration_minutes',
                'translation.summary.book' => fn ($query) => $query->with($this->readableBooks->listRelations($locale)),
            ])
            ->latest('last_read_at')
            ->limit(self::CONTINUE_LIMIT)
            ->get()
            ->map(fn (ReadingProgress $progress): array => [
                'summary_id' => $progress->translation->summary_id,
                'duration_minutes' => $progress->translation->summary->duration_minutes,
                'percent' => $progress->progress_percent,
                'book' => (new BookResource($progress->translation->summary->book))->toArray($request),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function banners(ContentLocale $locale): array
    {
        return Banner::query()
            ->live()
            ->whereIn('placement', ['home_top', 'home_middle'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Banner $banner): array => [
                'id' => $banner->id,
                'title' => $this->localized($banner->title, $locale),
                'body' => $this->localized($banner->body ?? [], $locale),
                'image_url' => $banner->image_url,
                'link_url' => $banner->link_url,
            ])
            ->values()
            ->all();
    }

    /**
     * One row for each of the member's first interests.
     *
     * @param  list<int>  $categoryIds
     * @return SupportCollection<int, Collection<int, Book>>
     */
    private function rows(User $user, ContentLocale $locale, array $categoryIds): SupportCollection
    {
        $rowIds = array_slice($categoryIds, 0, self::ROWS_LIMIT);

        if ($rowIds === []) {
            return collect();
        }

        return $this->readableBooks->inTurns($user, $locale, $rowIds)
            ->limit(count($rowIds) * self::ROW_BOOKS_LIMIT)
            ->get()
            ->groupBy('category_id')
            ->sortKeysUsing(fn (int $first, int $second): int => array_search($first, $rowIds, true) <=> array_search($second, $rowIds, true))
            ->map(fn (Collection $books): Collection => $books->take(self::ROW_BOOKS_LIMIT))
            ->values()
            ->toBase();
    }

    /**
     * Books the member has not finished and that home does not show yet.
     *
     * @param  SupportCollection<int, int>  $shownIds
     * @return Collection<int, Book>
     */
    private function moreBooks(User $user, ContentLocale $locale, SupportCollection $shownIds, string ...$order): Collection
    {
        $query = $this->readableBooks->unfinishedBy($user, $locale)->whereKeyNot($shownIds->all());

        foreach ($order as $column) {
            $query->orderByDesc($column);
        }

        return $query->orderByDesc('id')->limit(self::ROW_BOOKS_LIMIT)->get();
    }

    /**
     * The running streak with the last seven days. Null when there is none.
     *
     * @return array{current_days: int, is_done_today: bool, days: list<array{weekday: int, is_done: bool}>}|null
     */
    private function streak(Request $request, User $user): ?array
    {
        $streak = ReadingStreak::query()->where('user_id', $user->id)->first();
        $today = $this->clock->today($request);

        if ($streak === null || $streak->currentDaysOn($today) === 0) {
            return null;
        }

        return [
            'current_days' => $streak->current_days,
            'is_done_today' => $streak->last_activity_on?->toDateString() === $today->toDateString(),
            'days' => $streak->lastDays($today),
        ];
    }

    /**
     * The cheapest plan, for members who can still subscribe.
     *
     * @return array{price_from: int, currency: string}|null
     */
    private function membershipOffer(bool $isEntitled): ?array
    {
        $price = $isEntitled ? null : MembershipPlan::query()->where('is_active', true)->min('price');

        return $price === null ? null : ['price_from' => (int) $price, 'currency' => 'IDR'];
    }

    /**
     * @param  Collection<int, Book>  $books
     * @return array<int, array<string, mixed>>
     */
    private function bookList(Request $request, Collection $books): array
    {
        return $books
            ->map(fn (Book $book): array => (new BookResource($book))->toArray($request))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function localized(array $values, ContentLocale $locale): ?string
    {
        return $values[$locale->value] ?? collect($values)->filter()->first();
    }
}
