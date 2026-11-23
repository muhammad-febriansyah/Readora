<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ai\AskAssistantAction;
use App\Enums\BookStatus;
use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Book;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Ai\AssistantQuota;
use App\Services\Ai\TextGenerationException;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssistantController extends Controller
{
    private const int CONVERSATIONS_LIMIT = 50;

    private const int MESSAGES_LIMIT = 100;

    /**
     * Whether Libbi can be used and how many messages are left today.
     */
    public function status(Request $request, SettingRepository $settings, AssistantQuota $quota): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'available' => $settings->isAssistantConfigured() && $this->isEntitled($user),
            'daily_limit' => $quota->dailyLimit(),
            'remaining_today' => $quota->remaining($user),
        ]]);
    }

    /**
     * List the member's conversations.
     */
    public function conversations(Request $request): JsonResponse
    {
        $conversations = $request->user()->aiConversations()
            ->with('book:id,slug,title')
            ->latest('updated_at')
            ->limit(self::CONVERSATIONS_LIMIT)
            ->get(['id', 'user_id', 'book_id', 'title', 'updated_at']);

        return response()->json(['data' => $conversations->map(fn (AiConversation $conversation): array => [
            'id' => $conversation->id,
            'title' => $conversation->title,
            'book' => $conversation->book === null ? null : ['slug' => $conversation->book->slug, 'title' => $conversation->book->title],
            'updated_at' => $conversation->updated_at?->toIso8601String(),
        ])->values()]);
    }

    /**
     * Show one conversation with its latest messages.
     */
    public function show(Request $request, AiConversation $conversation): JsonResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 404);

        $messages = $conversation->messages()
            ->latest('id')
            ->limit(self::MESSAGES_LIMIT)
            ->get(['id', 'role', 'content', 'created_at'])
            ->reverse()
            ->values();

        return response()->json(['data' => [
            'id' => $conversation->id,
            'title' => $conversation->title,
            'messages' => $messages->map(fn (AiMessage $message): array => $this->messageData($message)),
        ]]);
    }

    /**
     * Send a message to Libbi.
     */
    public function store(Request $request, AskAssistantAction $ask, SettingRepository $settings, ContentLocaleResolver $locales): JsonResponse
    {
        $user = $request->user();

        abort_unless($this->isEntitled($user), 403, 'Libbi khusus member.');
        abort_unless($settings->isAssistantConfigured(), 503, 'Libbi belum tersedia.');

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'conversation_id' => ['nullable', 'integer'],
            'book' => ['nullable', 'string', 'max:255'],
        ]);

        $conversation = isset($validated['conversation_id'])
            ? $user->aiConversations()->with('book:id,slug,title,author,status')->findOrFail($validated['conversation_id'])
            : null;
        $book = $conversation === null ? $this->requestedBook($validated['book'] ?? null) : null;

        try {
            $reply = $ask->handle($user, trim($validated['message']), $conversation, $book, $locales->resolve($request));
        } catch (TextGenerationException $exception) {
            report($exception);

            return response()->json(['message' => 'Libbi sedang tidak tersedia. Coba lagi nanti.'], 503);
        }

        return response()->json(['data' => [
            'conversation_id' => $reply->ai_conversation_id,
            'message' => $this->messageData($reply),
        ]], 201);
    }

    /**
     * Delete a conversation. The daily quota is not affected.
     */
    public function destroy(Request $request, AiConversation $conversation): JsonResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 404);

        $conversation->delete();

        return response()->json(['message' => 'Percakapan dihapus.']);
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
            ->where('status', BookStatus::Published)
            ->first(['id', 'slug', 'title', 'author', 'status']);

        if ($book === null) {
            throw ValidationException::withMessages(['book' => 'Buku tidak ditemukan.']);
        }

        return $book;
    }

    /**
     * @return array{id: int, role: string, content: string, created_at: ?string}
     */
    private function messageData(AiMessage $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }
}
