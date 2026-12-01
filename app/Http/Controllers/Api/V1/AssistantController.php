<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ai\AskAssistantAction;
use App\Enums\AiFeature;
use App\Enums\AssistantMode;
use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiMessageReport;
use App\Models\Book;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Ai\AiTokenCosts;
use App\Services\Ai\AiTokenWallet;
use App\Services\Ai\AssistantQuota;
use App\Services\Ai\InsufficientAiTokensException;
use App\Services\Ai\LibbiMessages;
use App\Services\Ai\TextGenerationException;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssistantController extends Controller
{
    private const int CONVERSATIONS_LIMIT = 50;

    private const int EXCERPT_CHARACTERS = 120;

    public function __construct(
        private AssistantQuota $quota,
        private AiTokenCosts $tokenCosts,
        private AiTokenWallet $wallet,
        private LibbiMessages $messages,
        private ReadableBooks $readableBooks,
    ) {}

    /**
     * Whether Libbi can be used and how many messages and tokens are left.
     */
    public function status(Request $request, SettingRepository $settings): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'available' => $settings->isAssistantConfigured() && $this->isEntitled($user),
            'daily_limit' => $this->quota->dailyLimit(),
            ...$this->usageData($user),
        ]]);
    }

    /**
     * List the member's conversations.
     */
    public function conversations(Request $request): JsonResponse
    {
        $conversations = $request->user()->aiConversations()
            ->with(['book:id,slug,title,cover_image_path', 'latestMessage:ai_messages.id,ai_messages.ai_conversation_id,role,content,quiz'])
            ->latest('updated_at')
            ->limit(self::CONVERSATIONS_LIMIT)
            ->get(['id', 'user_id', 'book_id', 'title', 'updated_at']);

        return response()->json(['data' => $conversations->map(fn (AiConversation $conversation): array => [
            'id' => $conversation->id,
            'title' => $conversation->title,
            'book' => $conversation->book === null ? null : [
                'id' => $conversation->book->id,
                'slug' => $conversation->book->slug,
                'title' => $conversation->book->title,
                'cover_url' => $conversation->book->cover_url,
            ],
            'last_message' => $conversation->latestMessage === null ? null : [
                'role' => $conversation->latestMessage->role,
                'content' => Str::limit($conversation->latestMessage->quiz['question'] ?? $conversation->latestMessage->content, self::EXCERPT_CHARACTERS),
            ],
            'updated_at' => $conversation->updated_at?->toIso8601String(),
        ])->values()]);
    }

    /**
     * Show one conversation with its latest messages.
     */
    public function show(Request $request, AiConversation $conversation): JsonResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 404);

        return response()->json(['data' => [
            'id' => $conversation->id,
            'title' => $conversation->title,
            'messages' => $this->messages->latest($conversation, $request),
        ]]);
    }

    /**
     * Send a message to Libbi.
     */
    public function store(Request $request, AskAssistantAction $ask, SettingRepository $settings, ContentLocaleResolver $locales): JsonResponse
    {
        $user = $request->user();

        abort_unless($this->isEntitled($user), 403, __('Libbi khusus member.'));
        abort_unless($settings->isAssistantConfigured(), 503, __('Libbi belum tersedia.'));

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'conversation_id' => ['nullable', 'integer'],
            'book' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', Rule::enum(AssistantMode::class)],
            'chapter_id' => ['nullable', 'integer'],
        ]);

        $conversation = isset($validated['conversation_id'])
            ? $user->aiConversations()->with('book:id,slug,title,author,status')->findOrFail($validated['conversation_id'])
            : null;
        $book = $conversation === null ? $this->requestedBook($validated['book'] ?? null) : null;
        // A book has one room, so a client that does not know it yet still lands in it.
        $conversation ??= $book === null ? null : $user->aiConversations()->with('book:id,slug,title,author,status')->where('book_id', $book->id)->latest('updated_at')->latest('id')->first();

        try {
            $reply = $ask->handle(
                $user,
                trim($validated['message']),
                $conversation,
                $book,
                $locales->resolve($request),
                AssistantMode::from($validated['mode'] ?? AssistantMode::Ask->value),
                isset($validated['chapter_id']) ? (int) $validated['chapter_id'] : null,
            );
        } catch (InsufficientAiTokensException) {
            return response()->json([
                'message' => __('Kuota Libbi hari ini sudah habis.'),
                'code' => 'ai_quota_exceeded',
                ...$this->usageData($user),
            ], 429);
        } catch (TextGenerationException $exception) {
            report($exception);

            return response()->json(['message' => __('Libbi sedang tidak tersedia. Coba lagi nanti.')], 503);
        }

        return response()->json(['data' => [
            'conversation_id' => $reply->ai_conversation_id,
            'message' => $this->messages->one($reply, $request),
            'usage' => $this->usageData($user),
        ]], 201);
    }

    /**
     * Report an answer of Libbi. A second report of the same answer replaces the first.
     */
    public function report(Request $request, AiMessage $message): JsonResponse
    {
        abort_unless($message->role === 'assistant' && $message->conversation->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'reason' => ['required', Rule::in(AiMessageReport::REASONS)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $message->reports()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['reason' => $validated['reason'], 'note' => $validated['note'] ?? null],
        );

        return response()->json(['message' => __('Laporan terkirim.')], 201);
    }

    /**
     * Delete a conversation. Spent quota and tokens are not returned.
     */
    public function destroy(Request $request, AiConversation $conversation): JsonResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 404);

        $conversation->delete();

        return response()->json(['message' => __('Percakapan dihapus.')]);
    }

    /**
     * @return array{remaining_today: int, token_balance: int, token_cost: int}
     */
    private function usageData(User $user): array
    {
        return [
            'remaining_today' => $this->quota->remaining($user),
            'token_balance' => $this->wallet->balance($user->id),
            'token_cost' => $this->tokenCosts->for(AiFeature::AssistantMessage),
        ];
    }

    private function isEntitled(User $user): bool
    {
        return $user->isAdmin() || $user->hasActiveMembership();
    }

    /**
     * @throws ValidationException
     */
    private function requestedBook(?string $slug): ?Book
    {
        if ($slug === null) {
            return null;
        }

        $book = Book::query()
            ->where('slug', $slug)
            ->tap(fn ($query) => $this->readableBooks->onlyPublished($query))
            ->first(['id', 'slug', 'title', 'author', 'status']);

        if ($book === null) {
            throw ValidationException::withMessages(['book' => __('Buku tidak ditemukan.')]);
        }

        return $book;
    }
}
