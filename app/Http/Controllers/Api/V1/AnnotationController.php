<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Highlight;
use App\Models\Note;
use App\Models\SummaryChapter;
use App\Services\ContentAccess;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AnnotationController extends Controller
{
    private const int PER_PAGE = 30;

    private const int MAX_BOOK_HIGHLIGHTS = 500;

    private const array HIGHLIGHT_COLORS = ['yellow', 'green', 'blue', 'pink'];

    /**
     * Highlights and notes together, latest first, each with its book and chapter.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $page = DB::table('notes')->where('user_id', $userId)->selectRaw("'note' as type, id, created_at")
            ->unionAll(DB::table('highlights')->where('user_id', $userId)->selectRaw("'highlight' as type, id, created_at"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        /** @var list<object{type: string, id: int}> $rows */
        $rows = $page->items();
        $ids = collect($rows)->groupBy('type')->map->pluck('id');
        $chapter = ['chapter:id,summary_translation_id,position,title', 'chapter.translation:id,summary_id'];
        $book = fn ($query) => $query->select(['books.id', 'slug', 'title', 'cover_image_path']);
        $notes = Note::query()->whereKey($ids->get('note', collect())->all())->with([...$chapter, 'book' => $book])->get()->keyBy('id');
        $highlights = Highlight::query()->whereKey($ids->get('highlight', collect())->all())->with([...$chapter, 'chapter.translation.summary:id,book_id', 'chapter.translation.summary.book' => $book])->get()->keyBy('id');

        return response()->json([
            'data' => collect($rows)->map(fn (object $row): ?array => $row->type === 'note'
                ? $this->noteEntry($notes->get($row->id))
                : $this->highlightEntry($highlights->get($row->id)))->filter()->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /**
     * List the member's highlights.
     */
    public function highlights(Request $request): JsonResponse
    {
        $validated = $request->validate(['chapter_id' => ['nullable', 'integer']]);

        $highlights = Highlight::query()
            ->where('user_id', $request->user()->id)
            ->when($validated['chapter_id'] ?? null, fn ($query, int|string $chapter) => $query->where('summary_chapter_id', $chapter))
            ->latest()
            ->latest('id')
            ->paginate(50);

        return response()->json([
            'data' => $highlights->getCollection()->map(fn (Highlight $highlight): array => $this->highlightData($highlight))->values(),
            'meta' => ['current_page' => $highlights->currentPage(), 'last_page' => $highlights->lastPage(), 'total' => $highlights->total()],
        ]);
    }

    /**
     * Every highlight of the member in one book, in reading order, with its chapter.
     */
    public function bookHighlights(Request $request, Book $book): JsonResponse
    {
        $highlights = Highlight::query()
            ->where('user_id', $request->user()->id)
            ->whereHas('chapter.translation.summary', fn ($query) => $query->where('book_id', $book->id))
            ->with(['chapter:id,summary_translation_id,position,title', 'chapter.translation:id,summary_id'])
            ->limit(self::MAX_BOOK_HIGHLIGHTS)
            ->get()
            ->sortBy([
                fn (Highlight $first, Highlight $second): int => $first->chapter->position <=> $second->chapter->position,
                fn (Highlight $first, Highlight $second): int => $first->start_offset <=> $second->start_offset,
            ]);

        return response()->json(['data' => $highlights->map(fn (Highlight $highlight): array => [
            ...$this->highlightData($highlight),
            'chapter' => [
                'position' => $highlight->chapter->position,
                'title' => $highlight->chapter->title,
                'summary_id' => $highlight->chapter->translation->summary_id,
            ],
        ])->values()]);
    }

    /**
     * Highlight a passage in a chapter the member can read.
     */
    public function storeHighlight(Request $request, ContentAccess $access): JsonResponse
    {
        $validated = $request->validate([
            'chapter_id' => ['required', 'integer'],
            'start_offset' => ['required', 'integer', 'min:0'],
            'end_offset' => ['required', 'integer', 'gt:start_offset'],
            'color' => ['nullable', Rule::in(self::HIGHLIGHT_COLORS)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $chapter = $this->usableChapter($request, (int) $validated['chapter_id'], $access);
        $text = $chapter->plainText();
        $quote = mb_substr($text, $validated['start_offset'], $validated['end_offset'] - $validated['start_offset']);

        if ($validated['end_offset'] > mb_strlen($text) || trim($quote) === '' || mb_strlen($quote) > 2000) {
            throw ValidationException::withMessages(['end_offset' => __('Rentang teks tidak valid.')]);
        }

        // The same passage again only changes its color, so a request sent twice never doubles it.
        $highlight = Highlight::query()->updateOrCreate([
            'user_id' => $request->user()->id,
            'summary_chapter_id' => $chapter->id,
            'start_offset' => $validated['start_offset'],
            'end_offset' => $validated['end_offset'],
        ], [
            'quote' => $quote,
            'color' => $validated['color'] ?? 'yellow',
            ...(array_key_exists('note', $validated) ? ['note' => $validated['note']] : []),
        ]);

        return response()->json(['data' => $this->highlightData($highlight)], 201);
    }

    /**
     * Change a highlight's color or note.
     */
    public function updateHighlight(Request $request, Highlight $highlight): JsonResponse
    {
        abort_unless($highlight->user_id === $request->user()->id, 404);

        $highlight->update($request->validate([
            'color' => ['sometimes', Rule::in(self::HIGHLIGHT_COLORS)],
            'note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]));

        return response()->json(['data' => $this->highlightData($highlight)]);
    }

    /**
     * Delete a highlight.
     */
    public function destroyHighlight(Request $request, Highlight $highlight): JsonResponse
    {
        abort_unless($highlight->user_id === $request->user()->id, 404);

        $highlight->delete();

        return response()->json(['message' => __('Highlight dihapus.')]);
    }

    /**
     * List the member's notes.
     */
    public function notes(Request $request): JsonResponse
    {
        $validated = $request->validate(['book' => ['nullable', 'integer']]);

        $notes = Note::query()
            ->where('user_id', $request->user()->id)
            ->when($validated['book'] ?? null, fn ($query, int|string $book) => $query->where('book_id', $book))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(50);

        return response()->json([
            'data' => $notes->getCollection()->map(fn (Note $note): array => $this->noteData($note))->values(),
            'meta' => ['current_page' => $notes->currentPage(), 'last_page' => $notes->lastPage(), 'total' => $notes->total()],
        ]);
    }

    /**
     * Add a private note to a book or chapter.
     */
    public function storeNote(Request $request, ContentAccess $access, ReadableBooks $readableBooks): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required_without:chapter_id', 'nullable', 'integer'],
            'chapter_id' => ['nullable', 'integer'],
            'body' => ['required', 'string', 'max:5000'],
            'source' => ['nullable', Rule::in(Note::SOURCES)],
        ]);

        $bookId = null;

        if (isset($validated['chapter_id'])) {
            $chapter = $this->usableChapter($request, (int) $validated['chapter_id'], $access);
            $bookId = $chapter->translation->summary->book_id;
        } else {
            $bookId = Book::query()->whereKey($validated['book_id'])->tap(fn ($query) => $readableBooks->onlyPublished($query))->value('id');
        }

        if ($bookId === null) {
            throw ValidationException::withMessages(['book_id' => __('Buku tidak ditemukan.')]);
        }

        $note = Note::query()->create([
            'user_id' => $request->user()->id,
            'book_id' => $bookId,
            'summary_chapter_id' => $validated['chapter_id'] ?? null,
            'body' => $validated['body'],
            'source' => $validated['source'] ?? 'reader',
        ]);

        return response()->json(['data' => $this->noteData($note)], 201);
    }

    /**
     * Update a note.
     */
    public function updateNote(Request $request, Note $note): JsonResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        $note->update($request->validate(['body' => ['required', 'string', 'max:5000']]));

        return response()->json(['data' => $this->noteData($note)]);
    }

    /**
     * Delete a note.
     */
    public function destroyNote(Request $request, Note $note): JsonResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        $note->delete();

        return response()->json(['message' => __('Catatan dihapus.')]);
    }

    /**
     * @throws ValidationException
     */
    private function usableChapter(Request $request, int $chapterId, ContentAccess $access): SummaryChapter
    {
        $chapter = SummaryChapter::query()->find($chapterId);

        if ($chapter === null || ! $access->canUseChapter($request->user(), $chapter)) {
            throw ValidationException::withMessages(['chapter_id' => __('Bab ini tidak bisa diakses.')]);
        }

        return $chapter;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function noteEntry(?Note $note): ?array
    {
        return $note === null ? null : [
            'type' => 'note',
            'id' => $note->id,
            'text' => $note->body,
            'note' => null,
            'color' => null,
            'source' => $note->source,
            'created_at' => $note->created_at?->toIso8601String(),
            ...$this->place($note->book, $note->chapter),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function highlightEntry(?Highlight $highlight): ?array
    {
        return $highlight === null ? null : [
            'type' => 'highlight',
            'id' => $highlight->id,
            'text' => $highlight->quote,
            'note' => $highlight->note,
            'color' => $highlight->color,
            'source' => 'reader',
            'created_at' => $highlight->created_at?->toIso8601String(),
            ...$this->place($highlight->chapter->translation->summary->book, $highlight->chapter),
        ];
    }

    /**
     * Where an annotation was made.
     *
     * @return array<string, mixed>
     */
    private function place(Book $book, ?SummaryChapter $chapter): array
    {
        return [
            'book' => ['id' => $book->id, 'slug' => $book->slug, 'title' => $book->title, 'cover_url' => $book->cover_url],
            'chapter' => $chapter === null ? null : [
                'id' => $chapter->id,
                'position' => $chapter->position,
                'title' => $chapter->title,
                'summary_id' => $chapter->translation->summary_id,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function highlightData(Highlight $highlight): array
    {
        return [
            'id' => $highlight->id,
            'chapter_id' => $highlight->summary_chapter_id,
            'start_offset' => $highlight->start_offset,
            'end_offset' => $highlight->end_offset,
            'quote' => $highlight->quote,
            'color' => $highlight->color,
            'note' => $highlight->note,
            'created_at' => $highlight->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function noteData(Note $note): array
    {
        return [
            'id' => $note->id,
            'book_id' => $note->book_id,
            'chapter_id' => $note->summary_chapter_id,
            'body' => $note->body,
            'source' => $note->source,
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }
}
