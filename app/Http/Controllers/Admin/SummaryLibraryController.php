<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryStatus;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\SummaryDraft;
use App\Models\SummaryTranslation;
use App\Repositories\SettingRepository;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every summary version across the catalog in one place, plus the books that still have none.
 */
class SummaryLibraryController extends Controller
{
    use ValidatesListFilters;

    public const string VIEW_SUMMARIES = 'summaries';

    public const string VIEW_MISSING = 'missing';

    /**
     * Voice filters: an audio status, or "none" for versions without a voice yet.
     *
     * @var list<string>
     */
    private const array VOICE_FILTERS = ['none', 'pending', 'processing', 'ready', 'failed', 'stale'];

    /**
     * List summary versions, or books without any summary text.
     */
    public function index(Request $request, SettingRepository $settings): Response
    {
        $filters = $this->listFilters($request, ['updated_at', 'word_count', 'title'], [
            'view' => ['nullable', Rule::in([self::VIEW_SUMMARIES, self::VIEW_MISSING])],
            'status' => ['nullable', Rule::enum(SummaryStatus::class)],
            'locale' => ['nullable', Rule::enum(ContentLocale::class)],
            'duration' => ['nullable', 'integer', 'between:1,120'],
            'voice' => ['nullable', Rule::in(self::VOICE_FILTERS)],
        ]);
        $filters['view'] ??= self::VIEW_SUMMARIES;

        return Inertia::render('admin/summaries/index', [
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
            'counts' => $this->counts(),
            'durations' => $settings->group(SettingGroup::Content)['summary_durations'],
            'voiceReady' => $settings->isVoiceConfigured(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name'])->map(fn (Category $category): array => ['value' => (string) $category->id, 'label' => $category->name])->all(),
            'summaries' => $filters['view'] === self::VIEW_SUMMARIES ? $this->summaries($filters) : null,
            'books' => $filters['view'] === self::VIEW_MISSING ? $this->booksWithoutSummaries($filters) : null,
        ]);
    }

    /**
     * Delete one or more summary versions with their chapters and voice files.
     */
    public function destroy(Request $request, SummaryAudioStorage $audioStorage): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ], attributes: ['ids' => 'ringkasan']);

        $translations = SummaryTranslation::query()->with('summary:id,book_id')->whereKey($validated['ids'])->get();
        $audioPaths = $audioStorage->pathsFor(SummaryTranslation::query()->whereKey($translations->modelKeys()));

        DB::transaction(fn () => $translations->each->delete());
        $audioStorage->delete($audioPaths);
        Book::query()->whereKey($translations->pluck('summary.book_id')->unique()->all())->get()->each->unpublishIfEmpty();

        Inertia::flash('toast', ['type' => 'success', 'message' => $translations->count().' ringkasan dihapus.']);

        return back();
    }

    /**
     * Publish the chosen draft summaries that are ready; the rest are skipped with a reason.
     */
    public function publish(Request $request, SettingRepository $settings): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ], attributes: ['ids' => 'ringkasan']);

        $requiresVoice = (bool) $settings->group(SettingGroup::Ai)['voice_enabled'];
        $translations = SummaryTranslation::query()
            ->with(['audio:id,summary_translation_id,status,content_hash', 'chapters:id,summary_translation_id,position,title,content'])
            ->whereKey($validated['ids'])
            ->where('status', SummaryStatus::Draft)
            ->get();
        $published = 0;
        $withoutText = 0;
        $withoutVoice = 0;

        foreach ($translations as $translation) {
            if ($translation->chapters->isEmpty()) {
                $withoutText++;

                continue;
            }

            $voiceMatchesText = $translation->audio?->status === AudioStatus::Ready
                && $translation->audio->content_hash === SummaryTranslation::hashChapters($translation->chapters->all(), $translation->reflection);

            if ($requiresVoice && ! $voiceMatchesText) {
                $withoutVoice++;

                continue;
            }

            $translation->update(['status' => SummaryStatus::Published, 'published_at' => $translation->published_at ?? now()]);
            $published++;
        }

        $skipped = array_filter([
            $withoutText > 0 ? "{$withoutText} belum punya teks" : null,
            $withoutVoice > 0 ? "{$withoutVoice} voice-nya belum siap" : null,
        ]);
        $message = $published > 0 ? "{$published} ringkasan diterbitkan." : 'Tidak ada ringkasan yang diterbitkan.';

        Inertia::flash('toast', [
            'type' => $published > 0 ? 'success' : 'error',
            'message' => $skipped === [] ? $message : $message.' Dilewati: '.implode(', ', $skipped).'.',
        ]);

        return back();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function summaries(array $filters): LengthAwarePaginator
    {
        return SummaryTranslation::query()
            ->select('summary_translations.*')
            ->join('summaries', 'summaries.id', '=', 'summary_translations.summary_id')
            ->join('books', 'books.id', '=', 'summaries.book_id')
            ->with([
                'summary:id,book_id,duration_minutes',
                'summary.book:id,title,author,cover_image_path,status',
                'summary.drafts:id,summary_id,locale,status,error_message,updated_at',
                'audio:id,summary_translation_id,status,updated_at',
            ])
            ->when($filters['search'], function (Builder $query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn (Builder $query) => $query->whereLike('books.title', $pattern)->orWhereLike('books.author', $pattern));
            })
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('summary_translations.status', $status))
            ->when($filters['locale'], fn (Builder $query, string $locale) => $query->where('summary_translations.locale', $locale))
            ->when($filters['duration'], fn (Builder $query, int|string $minutes) => $query->where('summaries.duration_minutes', $minutes))
            ->when($filters['voice'] === 'none', fn (Builder $query) => $query->whereDoesntHave('audio'))
            ->when($filters['voice'] !== null && $filters['voice'] !== 'none', fn (Builder $query) => $query->whereHas('audio', fn (Builder $query) => $query->where('status', $filters['voice'])))
            ->when(
                $filters['sort'],
                fn (Builder $query, string $sort) => $query->orderBy($sort === 'title' ? 'books.title' : "summary_translations.{$sort}", $filters['direction']),
                fn (Builder $query) => $query->latest('summary_translations.updated_at'),
            )
            ->orderBy('summary_translations.id')
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(function (SummaryTranslation $translation): array {
                $summary = $translation->summary;
                $draft = $summary->drafts->first(fn (SummaryDraft $draft): bool => $draft->locale === $translation->locale);

                return [
                    'id' => $translation->id,
                    'book' => [
                        'id' => $summary->book->id,
                        'title' => $summary->book->title,
                        'author' => $summary->book->author,
                        'cover_url' => $summary->book->cover_url,
                        'status' => $summary->book->status->value,
                    ],
                    'summary_id' => $summary->id,
                    'duration_minutes' => $summary->duration_minutes,
                    'locale' => ['value' => $translation->locale->value, 'label' => $translation->locale->label()],
                    'status' => $translation->status->value,
                    'word_count' => $translation->word_count,
                    'audio_status' => $translation->audio?->status->value,
                    'audio_in_progress' => (bool) $translation->audio?->isInProgress(),
                    'draft' => $draft === null ? null : ['status' => $draft->status->value, 'is_running' => $draft->isRunning()],
                    'updated_at' => $translation->updated_at?->toIso8601String(),
                ];
            });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function booksWithoutSummaries(array $filters): LengthAwarePaginator
    {
        return Book::query()
            ->select(['id', 'title', 'author', 'cover_image_path', 'status', 'created_at'])
            ->whereDoesntHave('summaries.translations')
            ->withCount([
                'translations',
                'summaryDrafts as running_drafts_count' => fn (Builder $query) => $query
                    ->whereIn('summary_drafts.status', ['queued', 'generating'])
                    ->where('summary_drafts.updated_at', '>', now()->subMinutes(SummaryDraft::STALE_AFTER_MINUTES)),
            ])
            ->when($filters['search'], function (Builder $query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn (Builder $query) => $query->whereLike('title', $pattern)->orWhereLike('author', $pattern));
            })
            ->orderBy($filters['sort'] === 'title' ? 'title' : 'created_at', $filters['sort'] === 'title' ? $filters['direction'] : 'desc')
            ->orderBy('id')
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Book $book): array => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'cover_url' => $book->cover_url,
                'status' => $book->status->value,
                'has_translation' => (int) $book->getAttribute('translations_count') > 0,
                'ai_running' => (int) $book->getAttribute('running_drafts_count') > 0,
            ]);
    }

    /**
     * @return array{total: int, published: int, draft: int, voice_ready: int, missing_books: int}
     */
    private function counts(): array
    {
        $statuses = SummaryTranslation::query()->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return [
            'total' => (int) $statuses->sum(),
            'published' => (int) ($statuses[SummaryStatus::Published->value] ?? 0),
            'draft' => (int) ($statuses[SummaryStatus::Draft->value] ?? 0),
            'voice_ready' => SummaryTranslation::query()->whereHas('audio', fn (Builder $query) => $query->where('status', AudioStatus::Ready))->count(),
            'missing_books' => Book::query()->whereDoesntHave('summaries.translations')->count(),
        ];
    }
}
