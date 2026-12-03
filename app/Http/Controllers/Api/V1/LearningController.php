<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Flashcard;
use App\Models\Highlight;
use App\Models\Playlist;
use App\Models\ReadingPlan;
use App\Models\User;
use App\Services\ContentLocaleResolver;
use App\Services\LeaderboardCache;
use App\Services\ReadableBooks;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LearningController extends Controller
{
    private const int MAX_LIST_BOOKS = 100;

    public function __construct(private ReadableBooks $readableBooks, private ContentLocaleResolver $locales) {}

    /**
     * Flashcards, optionally only those due now.
     */
    public function flashcards(Request $request): JsonResponse
    {
        $cards = Flashcard::query()
            ->where('user_id', $request->user()->id)
            ->when($request->boolean('due'), fn ($query) => $query->where('next_review_at', '<=', now()))
            ->with($this->flashcardRelations($this->locales->resolve($request)))
            ->orderBy('next_review_at')
            ->paginate(50);

        return response()->json([
            'data' => $cards->getCollection()->map(fn (Flashcard $card): array => $this->flashcardData($card))->values(),
            'meta' => ['current_page' => $cards->currentPage(), 'last_page' => $cards->lastPage(), 'total' => $cards->total()],
        ]);
    }

    /**
     * Create a flashcard, optionally from one of the member's highlights.
     */
    public function storeFlashcard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'highlight_id' => ['nullable', 'integer'],
            'front' => ['required', 'string', 'max:1000'],
            'back' => ['nullable', 'required_without:highlight_id', 'string', 'max:2000'],
        ]);

        $highlight = null;

        if (isset($validated['highlight_id'])) {
            $highlight = Highlight::query()->where('user_id', $request->user()->id)->whereKey($validated['highlight_id'])->first();

            if ($highlight === null) {
                throw ValidationException::withMessages(['highlight_id' => __('Highlight tidak ditemukan.')]);
            }
        }

        $card = Flashcard::query()->create([
            'user_id' => $request->user()->id,
            'highlight_id' => $highlight?->id,
            'front' => $validated['front'],
            'back' => $validated['back'] ?? $highlight?->quote,
            'next_review_at' => now(),
        ]);

        return response()->json(['data' => $this->flashcardData($card->refresh()->load($this->flashcardRelations($this->locales->resolve($request))))], 201);
    }

    /**
     * Record how well a flashcard was remembered.
     */
    public function reviewFlashcard(Request $request, Flashcard $flashcard): JsonResponse
    {
        $this->ensureOwner($request, $flashcard);

        $validated = $request->validate(['rating' => ['required', 'integer', 'between:0,3']]);
        $flashcard->review((int) $validated['rating']);

        return response()->json(['data' => $this->flashcardData($flashcard->load($this->flashcardRelations($this->locales->resolve($request))))]);
    }

    /**
     * Delete a flashcard.
     */
    public function destroyFlashcard(Request $request, Flashcard $flashcard): JsonResponse
    {
        $this->ensureOwner($request, $flashcard);
        $flashcard->delete();

        return response()->json(['message' => __('Flashcard dihapus.')]);
    }

    /**
     * The member's playlists.
     */
    public function playlists(Request $request): JsonResponse
    {
        $playlists = Playlist::query()
            ->where('user_id', $request->user()->id)
            ->with(['books' => fn ($query) => $this->readableBooks->onlyPublished($query->select(['books.id', 'books.slug', 'books.title', 'books.cover_image_path'])->getQuery())])
            ->latest('updated_at')
            ->get();

        return response()->json(['data' => $playlists->map(fn (Playlist $playlist): array => [
            'id' => $playlist->id,
            'name' => $playlist->name,
            'books' => $playlist->books->map(fn (Book $book): array => $this->bookSummary($book))->values(),
        ])->values()]);
    }

    /**
     * Create a playlist.
     */
    public function storePlaylist(Request $request): JsonResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $playlist = Playlist::query()->create(['user_id' => $request->user()->id, 'name' => $validated['name']]);

        return response()->json(['data' => ['id' => $playlist->id, 'name' => $playlist->name, 'books' => []]], 201);
    }

    /**
     * Rename a playlist.
     */
    public function updatePlaylist(Request $request, Playlist $playlist): JsonResponse
    {
        $this->ensureOwner($request, $playlist);
        $playlist->update($request->validate(['name' => ['required', 'string', 'max:80']]));

        return response()->json(['data' => ['id' => $playlist->id, 'name' => $playlist->name]]);
    }

    /**
     * Delete a playlist.
     */
    public function destroyPlaylist(Request $request, Playlist $playlist): JsonResponse
    {
        $this->ensureOwner($request, $playlist);
        $playlist->delete();

        return response()->json(['message' => __('Playlist dihapus.')]);
    }

    /**
     * Replace the ordered books in a playlist.
     */
    public function syncPlaylistBooks(Request $request, Playlist $playlist): JsonResponse
    {
        $this->ensureOwner($request, $playlist);

        $playlist->books()->sync($this->orderedBookLinks($request));
        $playlist->touch();

        return response()->json(['data' => ['id' => $playlist->id, 'books_count' => $playlist->books()->count()]]);
    }

    /**
     * The member's reading plans with progress.
     */
    public function readingPlans(Request $request): JsonResponse
    {
        $plans = ReadingPlan::query()
            ->where('user_id', $request->user()->id)
            ->with(['books' => fn ($query) => $this->readableBooks->onlyPublished($query->select(['books.id', 'books.slug', 'books.title', 'books.cover_image_path'])->getQuery())])
            ->latest('updated_at')
            ->get();

        return response()->json(['data' => $plans->map(fn (ReadingPlan $plan): array => $this->planData($plan))->values()]);
    }

    /**
     * Create a reading plan.
     */
    public function storeReadingPlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'goal' => ['nullable', 'string', 'max:500'],
            'target_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $plan = DB::transaction(function () use ($request, $validated): ReadingPlan {
            $plan = ReadingPlan::query()->create([...$validated, 'user_id' => $request->user()->id]);
            $plan->books()->sync($this->orderedBookLinks($request, isRequired: false));

            return $plan;
        });

        return response()->json(['data' => $this->planData($plan->load(['books' => fn ($query) => $query->select(['books.id', 'books.slug', 'books.title', 'books.cover_image_path'])]))], 201);
    }

    /**
     * Change a reading plan. Books that stay keep their progress.
     */
    public function updateReadingPlan(Request $request, ReadingPlan $readingPlan): JsonResponse
    {
        $this->ensureOwner($request, $readingPlan);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:120'],
            'goal' => ['sometimes', 'nullable', 'string', 'max:500'],
            'target_date' => ['sometimes', 'nullable', 'date'],
        ]);

        DB::transaction(function () use ($request, $readingPlan, $validated): void {
            $readingPlan->update($validated);

            if ($request->has('book_ids')) {
                $readingPlan->books()->sync($this->orderedBookLinks($request));
            }
        });

        $readingPlan->load(['books' => fn ($query) => $this->readableBooks->onlyPublished($query->select(['books.id', 'books.slug', 'books.title', 'books.cover_image_path'])->getQuery())]);

        return response()->json(['data' => $this->planData($readingPlan)]);
    }

    /**
     * Mark a book in a plan as done or not done.
     */
    public function toggleReadingPlanBook(Request $request, ReadingPlan $readingPlan, Book $book): JsonResponse
    {
        $this->ensureOwner($request, $readingPlan);

        $validated = $request->validate(['is_completed' => ['required', 'boolean']]);
        $updated = $readingPlan->books()->updateExistingPivot($book->id, [
            'completed_at' => $validated['is_completed'] ? now() : null,
        ]);

        abort_if($updated === 0 && ! $readingPlan->books()->whereKey($book->id)->exists(), 404);

        return response()->json(['data' => ['is_completed' => (bool) $validated['is_completed']]]);
    }

    /**
     * Delete a reading plan.
     */
    public function destroyReadingPlan(Request $request, ReadingPlan $readingPlan): JsonResponse
    {
        $this->ensureOwner($request, $readingPlan);
        $readingPlan->delete();

        return response()->json(['message' => __('Rencana baca dihapus.')]);
    }

    /**
     * Rank members who opted in by summaries finished this week or overall.
     */
    public function leaderboard(Request $request, LeaderboardCache $leaderboardCache): JsonResponse
    {
        $validated = $request->validate(['period' => ['nullable', Rule::in(['week', 'all'])]]);
        $period = $validated['period'] ?? 'week';

        $rows = $leaderboardCache->remember($period, fn (): array => array_values(User::query()
            ->join('reading_progress', 'reading_progress.user_id', '=', 'users.id')
            ->where('users.show_on_leaderboard', true)
            ->whereNull('users.deactivated_at')
            ->whereNotNull('reading_progress.completed_at')
            ->when($period === 'week', fn ($query) => $query->where('reading_progress.completed_at', '>=', now()->startOfWeek()))
            ->groupBy('users.id', 'users.name', 'users.avatar')
            ->orderByDesc('finished_count')
            ->orderBy('users.id')
            ->limit(50)
            ->get(['users.id', 'users.name', 'users.avatar', DB::raw('count(*) as finished_count')])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'avatar_url' => $user->avatar_url, 'finished_count' => (int) $user->getAttribute('finished_count')])
            ->all()));

        return response()->json([
            'period' => $period,
            'data' => collect($rows)->map(fn (array $row, int $index): array => [
                'rank' => $index + 1,
                'name' => $row['name'],
                'avatar_url' => $row['avatar_url'],
                'finished_count' => $row['finished_count'],
                'is_me' => $row['id'] === $request->user()->id,
            ]),
        ]);
    }

    /**
     * Choose whether the member appears on the leaderboard.
     */
    public function updateLeaderboardPreference(Request $request): JsonResponse
    {
        $validated = $request->validate(['show_on_leaderboard' => ['required', 'boolean']]);

        $request->user()->forceFill(['show_on_leaderboard' => (bool) $validated['show_on_leaderboard']])->save();

        return response()->json(['data' => ['show_on_leaderboard' => $request->user()->show_on_leaderboard]]);
    }

    private function ensureOwner(Request $request, Model $model): void
    {
        abort_unless((int) $model->getAttribute('user_id') === $request->user()->id, 404);
    }

    /**
     * @return array<int, array{position: int}>
     *
     * @throws ValidationException
     */
    private function orderedBookLinks(Request $request, bool $isRequired = true): array
    {
        $validated = $request->validate([
            'book_ids' => [$isRequired ? 'present' : 'nullable', 'array', 'max:'.self::MAX_LIST_BOOKS],
            'book_ids.*' => ['integer', 'distinct'],
        ]);
        $bookIds = array_map('intval', $validated['book_ids'] ?? []);
        $publishedCount = Book::query()->whereKey($bookIds)->tap(fn ($query) => $this->readableBooks->onlyPublished($query))->count();

        if ($publishedCount !== count($bookIds)) {
            throw ValidationException::withMessages(['book_ids' => __('Ada buku yang tidak tersedia.')]);
        }

        $links = [];

        foreach ($bookIds as $position => $bookId) {
            $links[$bookId] = ['position' => $position];
        }

        return $links;
    }

    /**
     * The path from a card through its highlight to the book, with the title in the reader's language.
     * Cards typed by hand, or whose book is no longer published, have no book.
     *
     * @return array<int|string, Closure|string>
     */
    private function flashcardRelations(ContentLocale $locale): array
    {
        return [
            'highlight:id,summary_chapter_id',
            'highlight.chapter:id,summary_translation_id',
            'highlight.chapter.translation:id,summary_id',
            'highlight.chapter.translation.summary:id,book_id',
            'highlight.chapter.translation.summary.book' => fn (BelongsTo $query) => $this->readableBooks->onlyPublished($query->getQuery()->select(['books.id', 'books.slug', 'books.title', 'books.cover_image_path'])),
            'highlight.chapter.translation.summary.book.translations' => fn ($query) => $query->select(['id', 'book_id', 'locale', 'title'])->where('locale', $locale),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function flashcardData(Flashcard $card): array
    {
        /** @var Book|null $book Unpublished books are not loaded. */
        $book = $card->highlight?->chapter->translation->summary->book;

        return [
            'id' => $card->id,
            'highlight_id' => $card->highlight_id,
            'front' => $card->front,
            'back' => $card->back,
            'interval_days' => $card->interval_days,
            'repetitions' => $card->repetitions,
            'next_review_at' => $card->next_review_at->toIso8601String(),
            'book' => $book === null ? null : [...$this->bookSummary($book), 'title' => $book->translations->first()->title ?? $book->title],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function planData(ReadingPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'title' => $plan->title,
            'goal' => $plan->goal,
            'target_date' => $plan->target_date?->toDateString(),
            'completed_count' => $plan->books->filter(fn (Book $book): bool => $book->getRelation('pivot')->getAttribute('completed_at') !== null)->count(),
            'books' => $plan->books->map(fn (Book $book): array => [
                ...$this->bookSummary($book),
                'is_completed' => $book->getRelation('pivot')->getAttribute('completed_at') !== null,
            ])->values(),
        ];
    }

    /**
     * @return array{id: int, slug: string, title: string, cover_url: ?string}
     */
    private function bookSummary(Book $book): array
    {
        return ['id' => $book->id, 'slug' => $book->slug, 'title' => $book->title, 'cover_url' => $book->cover_url];
    }
}
