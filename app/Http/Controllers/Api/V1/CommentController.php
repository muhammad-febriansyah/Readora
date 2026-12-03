<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Comments\StoreCommentAction;
use App\Enums\CommentReactionType;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\CommentPhoto;
use App\Models\CommentReaction;
use App\Models\CommentReport;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    public const int MAX_PHOTOS = 3;

    private const int MAX_PHOTOS_PER_DAY = 30;

    public function __construct(private ReadableBooks $readableBooks) {}

    /**
     * Visible comments on a book, without users the reader has blocked.
     */
    public function index(Request $request, Book $book): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        $reader = $request->user('sanctum');
        $comments = BookComment::query()
            ->where('book_id', $book->id)
            ->visibleTo($reader)
            ->with(['user:id,name,avatar', ...$this->photoRelation($reader)])
            ->latest()
            ->latest('id')
            ->paginate(20);

        $reactions = $this->reactions($comments->getCollection()->modelKeys(), $reader);

        return response()->json([
            'data' => $comments->getCollection()->map(fn (BookComment $comment): array => $this->commentData($comment, $reader, $reactions[$comment->id] ?? []))->values(),
            'meta' => ['current_page' => $comments->currentPage(), 'last_page' => $comments->lastPage(), 'total' => $comments->total()],
        ]);
    }

    /**
     * Post a comment, with up to three photos. Requires a verified email to limit spam.
     */
    public function store(Request $request, Book $book, StoreCommentAction $storeComment): JsonResponse
    {
        abort_unless($this->readableBooks->canOpen($book), 404);

        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['body' => __('Verifikasi email dulu sebelum berkomentar.')]);
        }

        $validated = $request->validate([
            'body' => ['required_without:photos', 'nullable', 'string', 'min:2', 'max:1000'],
            'photos' => ['nullable', 'array', 'list', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
            'accept_rules' => ['nullable', 'boolean'],
        ], [
            'photos.max' => __('Maksimal 3 foto.'),
            'photos.*.mimes' => __('Foto harus JPG, PNG, atau WebP.'),
            'photos.*.max' => __('Ukuran foto maksimal 5 MB.'),
            'photos.*.dimensions' => __('Dimensi foto maksimal 4096 x 4096 piksel.'),
        ]);

        /** @var list<UploadedFile> $photos */
        $photos = array_values($request->file('photos') ?? []);

        if ($photos !== []) {
            $this->ensurePhotosAllowed($user, count($photos), $request->boolean('accept_rules'));
        }

        $comment = $storeComment->handle($user, $book, trim((string) ($validated['body'] ?? '')), $photos);

        return response()->json(['data' => $this->commentData($comment->load('photos'), $user, [])], 201);
    }

    /**
     * Put a reaction on a comment or take it back.
     */
    public function react(Request $request, BookComment $comment): JsonResponse
    {
        $validated = $request->validate(['type' => ['required', Rule::enum(CommentReactionType::class)], 'is_on' => ['required', 'boolean']]);
        $user = $request->user();

        abort_unless(BookComment::query()->whereKey($comment->id)->visibleTo($user)->exists(), 404);
        abort_unless($this->readableBooks->canOpen($comment->book), 404);

        $reaction = ['book_comment_id' => $comment->id, 'user_id' => $user->id, 'type' => $validated['type']];

        if ($request->boolean('is_on')) {
            CommentReaction::query()->firstOrCreate($reaction);
        } else {
            CommentReaction::query()->where($reaction)->delete();
        }

        return response()->json(['data' => $this->reactions([$comment->id], $user)[$comment->id] ?? []]);
    }

    /**
     * Delete the member's own comment.
     */
    public function destroy(Request $request, BookComment $comment): JsonResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 404);

        $comment->delete();

        return response()->json(['message' => __('Komentar dihapus.')]);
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

        if ($comment->reports()->count() >= BookComment::REPORTS_TO_HIDE) {
            $comment->update(['is_hidden' => true]);
        }

        return response()->json(['message' => __('Laporan diterima.')]);
    }

    /**
     * Users the member has blocked, latest first.
     */
    public function blocks(Request $request): JsonResponse
    {
        $blocks = UserBlock::query()
            ->where('user_id', $request->user()->id)
            ->with('blockedUser:id,name,avatar')
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $blocks->getCollection()->map(fn (UserBlock $block): array => [
                'id' => $block->blockedUser->id,
                'name' => $block->blockedUser->name,
                'avatar_url' => $block->blockedUser->avatar_url,
                'blocked_at' => $block->created_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $blocks->currentPage(), 'last_page' => $blocks->lastPage(), 'total' => $blocks->total()],
        ]);
    }

    /**
     * Block a user so their comments no longer appear.
     */
    public function block(Request $request, User $user): JsonResponse
    {
        abort_if($user->id === $request->user()->id, 422, __('Tidak bisa memblokir diri sendiri.'));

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
     * Photos wait for an admin, so others only see the approved ones.
     *
     * @return array<string, mixed>
     */
    private function photoRelation(?User $reader): array
    {
        return ['photos' => fn ($query) => $query
            ->where(fn ($query) => $query
                ->whereNotNull('approved_at')
                ->when($reader !== null, fn ($query) => $query->orWhereHas('comment', fn ($query) => $query->where('user_id', $reader?->id))))
            ->orderBy('id')];
    }

    private function ensurePhotosAllowed(User $user, int $count, bool $acceptsRules): void
    {
        if ($user->community_rules_accepted_at === null && ! $acceptsRules) {
            throw ValidationException::withMessages(['accept_rules' => __('Setujui pedoman komunitas dulu.')]);
        }

        $sentToday = CommentPhoto::query()
            ->whereHas('comment', fn ($query) => $query->where('user_id', $user->id))
            ->where('created_at', '>=', now()->subDay())
            ->count();

        if ($sentToday + $count > self::MAX_PHOTOS_PER_DAY) {
            throw ValidationException::withMessages(['photos' => __('Batas foto hari ini sudah tercapai. Coba lagi besok.')]);
        }
    }

    /**
     * Reactions of each comment, the most used first.
     *
     * @param  array<int, int|string>  $commentIds
     * @return array<int, list<array{type: string, emoji: string, count: int, is_mine: bool}>>
     */
    private function reactions(array $commentIds, ?User $reader): array
    {
        $rows = CommentReaction::query()
            ->toBase()
            ->selectRaw('book_comment_id, type, COUNT(*) as total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) as is_mine', [$reader->id ?? 0])
            ->whereIn('book_comment_id', $commentIds)
            ->groupBy('book_comment_id', 'type')
            ->orderByDesc('total')
            ->orderBy('type')
            ->get();

        $reactions = [];

        foreach ($rows as $row) {
            $type = CommentReactionType::from($row->type);
            $reactions[(int) $row->book_comment_id][] = ['type' => $type->value, 'emoji' => $type->emoji(), 'count' => (int) $row->total, 'is_mine' => (bool) $row->is_mine];
        }

        return $reactions;
    }

    /**
     * @param  list<array{type: string, emoji: string, count: int, is_mine: bool}>  $reactions
     * @return array<string, mixed>
     */
    private function commentData(BookComment $comment, ?User $reader, array $reactions): array
    {
        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'author' => ['id' => $comment->user->id, 'name' => $comment->user->name, 'avatar_url' => $comment->user->avatar_url],
            'is_mine' => $reader?->id === $comment->user_id,
            'photos' => $comment->photos->map(fn (CommentPhoto $photo): array => [
                'id' => $photo->id,
                'url' => $photo->url,
                'width' => $photo->width,
                'height' => $photo->height,
                'is_pending' => $photo->approved_at === null,
            ])->values(),
            'reactions' => $reactions,
            'created_at' => $comment->created_at?->toIso8601String(),
        ];
    }
}
