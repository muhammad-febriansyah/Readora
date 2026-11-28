<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Highlight;
use App\Models\Note;
use App\Models\SummaryChapter;
use App\Services\ContentAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AnnotationController extends Controller
{
    private const array HIGHLIGHT_COLORS = ['yellow', 'green', 'blue', 'pink'];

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
            throw ValidationException::withMessages(['end_offset' => 'Rentang teks tidak valid.']);
        }

        $highlight = Highlight::query()->create([
            'user_id' => $request->user()->id,
            'summary_chapter_id' => $chapter->id,
            'start_offset' => $validated['start_offset'],
            'end_offset' => $validated['end_offset'],
            'quote' => $quote,
            'color' => $validated['color'] ?? 'yellow',
            'note' => $validated['note'] ?? null,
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

        return response()->json(['message' => 'Highlight dihapus.']);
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
    public function storeNote(Request $request, ContentAccess $access): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required_without:chapter_id', 'nullable', 'integer'],
            'chapter_id' => ['nullable', 'integer'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $bookId = null;

        if (isset($validated['chapter_id'])) {
            $chapter = $this->usableChapter($request, (int) $validated['chapter_id'], $access);
            $bookId = $chapter->translation->summary->book_id;
        } else {
            $bookId = Book::query()->whereKey($validated['book_id'])->where('status', 'published')->value('id');
        }

        if ($bookId === null) {
            throw ValidationException::withMessages(['book_id' => 'Buku tidak ditemukan.']);
        }

        $note = Note::query()->create([
            'user_id' => $request->user()->id,
            'book_id' => $bookId,
            'summary_chapter_id' => $validated['chapter_id'] ?? null,
            'body' => $validated['body'],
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

        return response()->json(['message' => 'Catatan dihapus.']);
    }

    /**
     * @throws ValidationException
     */
    private function usableChapter(Request $request, int $chapterId, ContentAccess $access): SummaryChapter
    {
        $chapter = SummaryChapter::query()->find($chapterId);

        if ($chapter === null || ! $access->canUseChapter($request->user(), $chapter)) {
            throw ValidationException::withMessages(['chapter_id' => 'Bab ini tidak bisa diakses.']);
        }

        return $chapter;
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
            'created_at' => $note->created_at?->toIso8601String(),
            'updated_at' => $note->updated_at?->toIso8601String(),
        ];
    }
}
