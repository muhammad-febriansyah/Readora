<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\CommentReport;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    /**
     * Visible comments on a book, without users the reader has blocked.
     */
    public function index(Request $request, Book $book): JsonResponse
    {
        abort_unless($book->status === BookStatus::Published, 404);

        $reader = $request->user('sanctum');
        $blockedIds = $reader === null ? [] : UserBlock::query()->where('user_id', $reader->id)->pluck('blocked_user_id')->all();

        $comments = $book->hasMany(BookComment::class)
            ->where('is_hidden', false)
            ->when($blockedIds !== [], fn ($query) => $query->whereNotIn('user_id', $blockedIds))
            ->whereHas('user', fn ($query) => $query->whereNull('deactivated_at'))
            ->with('user:id,name')
            ->latest()
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $comments->getCollection()->map(fn (BookComment $comment): array => $this->commentData($comment, $reader))->values(),
            'meta' => ['current_page' => $comments->currentPage(), 'last_page' => $comments->lastPage(), 'total' => $comments->total()],
        ]);
    }

    /**
     * Post a comment. Requires a verified email to limit spam.
     */
    public function store(Request $request, Book $book): JsonResponse
    {
        abort_unless($book->status === BookStatus::Published, 404);

        if (! $request->user()->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['body' => 'Verifikasi email dulu sebelum berkomentar.']);
        }

        $validated = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1000']]);

        $comment = BookComment::query()->create([
            'user_id' => $request->user()->id,
            'book_id' => $book->id,
            'body' => trim($validated['body']),
        ])->setRelation('user', $request->user());

        return response()->json(['data' => $this->commentData($comment, $request->user())], 201);
    }

    /**
     * Delete the member's own comment.
     */
    public function destroy(Request $request, BookComment $comment): JsonResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 404);

        $comment->delete();

        return response()->json(['message' => 'Komentar dihapus.']);
    }

    /**
     * Report a comment for moderation.
     */
    public function report(Request $request, BookComment $comment): JsonResponse
    {
        abort_if($comment->user_id === $request->user()->id || $comment->is_hidden, 404);

        $validated = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);

        CommentReport::query()->firstOrCreate(
            ['book_comment_id' => $comment->id, 'user_id' => $request->user()->id],
            ['reason' => $validated['reason']],
        );

        return response()->json(['message' => 'Laporan diterima.']);
    }

    /**
     * Block a user so their comments no longer appear.
     */
    public function block(Request $request, User $user): JsonResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Tidak bisa memblokir diri sendiri.');

        UserBlock::query()->firstOrCreate(['user_id' => $request->user()->id, 'blocked_user_id' => $user->id]);

        return response()->json(['data' => ['is_blocked' => true]]);
    }

    /**
     * Remove a block.
     */
    public function unblock(Request $request, User $user): JsonResponse
    {
        UserBlock::query()->where('user_id', $request->user()->id)->where('blocked_user_id', $user->id)->delete();

        return response()->json(['data' => ['is_blocked' => false]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function commentData(BookComment $comment, ?User $reader): array
    {
        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'author' => ['id' => $comment->user->id, 'name' => $comment->user->name],
            'is_mine' => $reader?->id === $comment->user_id,
            'created_at' => $comment->created_at?->toIso8601String(),
        ];
    }
}
