<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\SaveBookAction;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBookRequest;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\DeepDiveReport;
use App\Models\Summary;
use App\Models\SummaryDraft;
use App\Models\SummaryTranslation;
use App\Repositories\BookRepository;
use App\Repositories\SettingRepository;
use App\Services\RelatedBookFinder;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    /**
     * Number of books per page in the book picker.
     */
    private const int LOOKUP_PAGE_SIZE = 25;

    /**
     * List books for admins.
     */
    public function index(Request $request, BookRepository $books): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(BookStatus::class)],
            'sort' => ['nullable', Rule::in(BookRepository::ADMIN_SORTABLE_COLUMNS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in(BookRepository::ADMIN_PAGE_SIZES)],
        ]);

        $search = filled($filters['search'] ?? null) ? trim($filters['search']) : null;
        $categoryId = isset($filters['category']) ? (int) $filters['category'] : null;
        $status = $filters['status'] ?? null;
        $sort = $filters['sort'] ?? null;
        $direction = $filters['direction'] ?? 'asc';
        $perPage = (int) ($filters['per_page'] ?? 20);

        return Inertia::render('admin/books/index', [
            'books' => $books->paginateForAdmin($search, $categoryId, $status, $sort, $direction, $perPage)->through(fn (Book $book): array => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'cover_url' => $book->cover_url,
                'category' => $book->category->name,
                'status' => $book->status->value,
                'access_level' => $book->access_level->value,
                'locales' => $book->translations->map(fn (BookTranslation $translation): string => $translation->locale->value)->values(),
                'summaries_count' => (int) $book->getAttribute('summaries_count'),
                'updated_at' => $book->updated_at?->toIso8601String(),
            ]),
            'categories' => $books->categoryFilterOptions(),
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
                'status' => $status,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'pageSizes' => BookRepository::ADMIN_PAGE_SIZES,
        ]);
    }

    /**
     * Show the form for creating a book.
     */
    public function create(BookRepository $books, SettingRepository $settings): Response
    {
        return Inertia::render('admin/books/create', [
            'categories' => $books->categoryOptions(),
            'locales' => $this->localeOptions($settings),
            'defaultLocale' => $settings->group(SettingGroup::Content)['default_locale'],
        ]);
    }

    /**
     * Store a new book.
     */
    public function store(SaveBookRequest $request, SaveBookAction $saveBook): RedirectResponse
    {
        $book = $saveBook->handle($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Buku dibuat. Sekarang buat ringkasannya.']);

        return to_route('admin.books.setup', $book);
    }

    /**
     * Search books for the book picker, one page at a time, with category, status and summary filters.
     */
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(BookStatus::class)],
            'summaries' => ['nullable', Rule::in(['none', 'some'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim($validated['search'] ?? '');
        $pattern = '%'.addcslashes($search, '%_\\').'%';

        $books = Book::query()
            ->select(['id', 'title', 'author', 'status', 'category_id', 'cover_image_path'])
            ->with('category:id,name')
            ->withCount('summaryTranslations')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('title', $pattern)->orWhereLike('author', $pattern)))
            ->when($validated['category'] ?? null, fn ($query, int|string $category) => $query->where('category_id', $category))
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when(($validated['summaries'] ?? null) === 'none', fn ($query) => $query->whereDoesntHave('summaryTranslations'))
            ->when(($validated['summaries'] ?? null) === 'some', fn ($query) => $query->whereHas('summaryTranslations'))
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(self::LOOKUP_PAGE_SIZE);

        return response()->json([
            'data' => $books->getCollection()->map(fn (Book $book): array => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'status' => $book->status->value,
                'cover_url' => $book->cover_url,
                'category' => $book->category?->name,
                'summaries_count' => (int) $book->getAttribute('summary_translations_count'),
            ])->values(),
            'meta' => ['total' => $books->total(), 'current_page' => $books->currentPage(), 'last_page' => $books->lastPage(), 'from' => $books->firstItem(), 'to' => $books->lastItem()],
        ]);
    }

    /**
     * Show the form for editing a book and its summaries.
     */
    public function edit(Book $book, BookRepository $books, SettingRepository $settings, RelatedBookFinder $relatedBookFinder): Response
    {
        return Inertia::render('admin/books/edit', [
            'book' => fn (): array => $this->bookProps($book, $settings),
            'summaries' => fn (): Collection => $this->summaryProps($book),
            'categories' => fn (): array => $books->categoryOptions(),
            'locales' => fn (): array => $this->localeOptions($settings, $this->savedLocales($book)),
            'relatedPreview' => fn (): array => $this->relatedPreview($book, $relatedBookFinder, $settings->group(SettingGroup::Content)['default_locale'], $this->savedLocales($book)),
            'durationOptions' => fn (): array => $settings->group(SettingGroup::Content)['summary_durations'],
            'deepDives' => fn (): object => (object) DeepDiveReport::query()
                ->where('book_id', $book->id)
                ->get(['id', 'book_id', 'locale', 'status', 'content', 'error_message', 'updated_at'])
                ->mapWithKeys(fn (DeepDiveReport $report): array => [
                    $report->locale->value => [
                        'status' => $report->status->value,
                        'content' => $report->content,
                        'error_message' => $report->error_message,
                        'is_running' => $report->isRunning(),
                        'updated_at' => $report->updated_at?->toIso8601String(),
                    ],
                ])
                ->all(),
        ]);
    }

    /**
     * The editable book fields with one entry per saved language.
     *
     * @return array<string, mixed>
     */
    private function bookProps(Book $book, SettingRepository $settings): array
    {
        $book->loadMissing([
            'translations:id,book_id,locale,title,overview,learning_points,target_readers,tags',
            'authors:id,name,slug',
            'authors.translations:id,author_id,locale,bio',
        ]);

        $translations = $book->translations->mapWithKeys(fn (BookTranslation $translation): array => [
            $translation->locale->value => [
                'title' => $translation->title,
                'overview' => $translation->overview,
                'learning_points' => implode("\n", $translation->learning_points ?? []),
                'target_readers' => implode("\n", $translation->target_readers ?? []),
                'tags' => implode(', ', $translation->tags ?? []),
            ],
        ]);

        if ($translations->isEmpty()) {
            $translations = collect([$settings->group(SettingGroup::Content)['default_locale'] => [
                'title' => $book->title,
                'overview' => null,
                'learning_points' => '',
                'target_readers' => '',
                'tags' => implode(', ', $book->tags ?? []),
            ]]);
        }

        return [
            'id' => $book->id,
            'slug' => $book->slug,
            'title' => $book->title,
            'author' => $book->author,
            'category_id' => $book->category_id,
            'sub_category_id' => $book->sub_category_id,
            'tier' => $book->tier,
            'status' => $book->status->value,
            'access_level' => $book->access_level->value,
            'is_featured' => $book->is_featured,
            'is_popular' => $book->is_popular,
            'rating' => $book->rating,
            'rating_count' => $book->rating_count,
            'cover_url' => $book->cover_url,
            'translations' => $translations->toArray(),
            'saved_locales' => $this->savedLocales($book),
            'has_published_summary' => $book->hasPublishedSummary(),
            'author_profiles' => $book->authors->map(fn (Author $author): array => [
                'id' => $author->id,
                'name' => $author->name,
                'bios' => (object) $author->translations->filter(fn (AuthorTranslation $translation): bool => filled($translation->bio))
                    ->mapWithKeys(fn (AuthorTranslation $translation): array => [$translation->locale->value => $translation->bio])
                    ->all(),
            ])->values(),
        ];
    }

    /**
     * The languages the book already has content in.
     *
     * @return list<string>
     */
    private function savedLocales(Book $book): array
    {
        $book->loadMissing('translations:id,book_id,locale,title,overview,learning_points,target_readers,tags');

        return $book->translations->map(fn (BookTranslation $translation): string => $translation->locale->value)->values()->all();
    }

    /**
     * Every duration with the status of each language, its audio, and its AI draft.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function summaryProps(Book $book): Collection
    {
        $book->load([
            'summaries:id,book_id,duration_minutes',
            'summaries.translations:id,summary_id,locale,status,word_count',
            'summaries.translations.audio:id,summary_translation_id,status',
            'summaries.drafts:id,summary_id,locale,status,error_message,updated_at',
        ]);

        return $book->summaries->sortBy('duration_minutes')->values()->map(fn (Summary $summary): array => [
            'id' => $summary->id,
            'duration_minutes' => $summary->duration_minutes,
            'translations' => (object) $summary->translations->mapWithKeys(fn (SummaryTranslation $translation): array => [
                $translation->locale->value => [
                    'status' => $translation->status->value,
                    'word_count' => $translation->word_count,
                    'audio_status' => $translation->audio?->status->value,
                ],
            ])->all(),
            'drafts' => (object) $summary->drafts->mapWithKeys(fn (SummaryDraft $draft): array => [
                $draft->locale->value => [
                    'status' => $draft->status->value,
                    'is_running' => $draft->isRunning(),
                    'error_message' => $draft->error_message,
                ],
            ])->all(),
        ]);
    }

    /**
     * Update a book.
     */
    public function update(SaveBookRequest $request, Book $book, SaveBookAction $saveBook): RedirectResponse
    {
        $saveBook->handle($request->validated(), $book);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Buku disimpan.']);

        return to_route('admin.books.edit', $book);
    }

    /**
     * Delete a book with its translations, summaries, and cover.
     */
    public function destroy(Book $book, SummaryAudioStorage $audioStorage): RedirectResponse
    {
        $coverPath = $book->cover_image_path;
        $audioPaths = $audioStorage->pathsFor(
            SummaryTranslation::query()->whereHas('summary', fn ($query) => $query->whereBelongsTo($book)),
        );

        $book->delete();
        $audioStorage->delete($audioPaths);

        if ($coverPath !== null) {
            Storage::disk(SaveBookAction::DISK)->delete($coverPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Buku dihapus.']);

        $previous = url()->previous();

        // Deleting from the list keeps its search, filters, and page; deleting from the edit page goes back to the list.
        return parse_url($previous, PHP_URL_PATH) === parse_url(route('admin.books.index'), PHP_URL_PATH)
            ? redirect()->to($previous)
            : to_route('admin.books.index');
    }

    /**
     * The related books the app would show, in the default language or the book's first language.
     *
     * @param  list<string>  $savedLocales
     * @return array{locale: string|null, books: list<array{id: int, title: string, author: string|null, cover_url: string|null}>}
     */
    private function relatedPreview(Book $book, RelatedBookFinder $finder, string $defaultLocale, array $savedLocales): array
    {
        $locale = in_array($defaultLocale, $savedLocales, true) ? $defaultLocale : ($savedLocales[0] ?? null);

        if ($locale === null) {
            return ['locale' => null, 'books' => []];
        }

        $ids = $finder->ids($book, ContentLocale::from($locale));
        $books = Book::query()->whereIn('id', $ids)->get(['id', 'title', 'author', 'cover_image_path'])->keyBy('id');

        return [
            'locale' => $locale,
            'books' => collect($ids)
                ->map(fn (int $id): ?Book => $books->get($id))
                ->filter()
                ->map(fn (Book $related): array => ['id' => $related->id, 'title' => $related->title, 'author' => $related->author, 'cover_url' => $related->cover_url])
                ->values()
                ->all(),
        ];
    }

    /**
     * Active languages plus any language the book already has content in.
     *
     * @param  list<string>  $savedLocales
     * @return list<array{value: string, label: string}>
     */
    private function localeOptions(SettingRepository $settings, array $savedLocales = []): array
    {
        $activeLocales = $settings->group(SettingGroup::Content)['languages'];
        $options = [];

        foreach (ContentLocale::cases() as $locale) {
            if (in_array($locale->value, [...$activeLocales, ...$savedLocales], true)) {
                $options[] = ['value' => $locale->value, 'label' => $locale->label()];
            }
        }

        return $options;
    }
}
