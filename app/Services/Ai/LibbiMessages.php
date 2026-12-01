<?php

namespace App\Services\Ai;

use App\Enums\ContentLocale;
use App\Http\Resources\V1\BookResource;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Book;
use App\Services\ContentLocaleResolver;
use App\Services\ReadableBooks;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Messages of a room as the app reads them.
 */
class LibbiMessages
{
    private const int LIMIT = 100;

    public function __construct(private ReadableBooks $readableBooks, private ContentLocaleResolver $locales) {}

    /**
     * The latest messages, oldest first.
     *
     * @return list<array<string, mixed>>
     */
    public function latest(AiConversation $conversation, Request $request): array
    {
        $messages = $conversation->messages()
            ->withExists(['reports as is_reported' => fn ($query) => $query->where('user_id', $conversation->user_id)])
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->reverse();

        $books = $this->books($messages->toBase(), $this->locales->resolve($request));

        return array_values($messages->map(fn (AiMessage $message): array => $this->data($message, $books, $request))->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function one(AiMessage $message, Request $request): array
    {
        return $this->data($message, $this->books(collect([$message]), $this->locales->resolve($request)), $request);
    }

    /**
     * @param  Collection<int, AiMessage>  $messages
     * @return Collection<string, Book>
     */
    private function books(Collection $messages, ContentLocale $locale): Collection
    {
        $slugs = $messages->flatMap(fn (AiMessage $message): array => $message->book_slugs ?? [])->unique();

        return $slugs->isEmpty()
            ? collect()
            : $this->readableBooks->query($locale)->whereIn('slug', $slugs->values()->all())->get()->toBase()->keyBy('slug');
    }

    /**
     * @param  Collection<string, Book>  $books
     * @return array<string, mixed>
     */
    private function data(AiMessage $message, Collection $books, Request $request): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'mode' => $message->mode?->value,
            'chapter_id' => $message->summary_chapter_id,
            'sources' => $message->sources ?? [],
            'suggestions' => $message->suggestions ?? [],
            'quiz' => $message->quiz,
            'books' => collect($message->book_slugs ?? [])
                ->map(fn (string $slug): ?Book => $books->get($slug))
                ->filter()
                ->map(fn (Book $book): array => (new BookResource($book))->resolve($request))
                ->values()
                ->all(),
            'is_reported' => (bool) $message->getAttribute('is_reported'),
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }
}
