<?php

namespace App\Actions\Ai;

use App\Enums\AssistantMode;
use App\Enums\ContentLocale;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Book;
use App\Models\SummaryChapter;
use App\Models\User;
use App\Services\Ai\AssistantContextBuilder;
use App\Services\Ai\AssistantQuota;
use App\Services\Ai\InsufficientAiTokensException;
use App\Services\Ai\LibbiPrompt;
use App\Services\Ai\LibbiReply;
use App\Services\Ai\OpenAiTextGenerator;
use App\Services\Ai\TextGenerationException;
use App\Services\ReadableBooks;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class AskAssistantAction
{
    private const int HISTORY_MESSAGES = 10;

    private const int MAX_SOURCES = 4;

    private const int MAX_OUTPUT_TOKENS = 1600;

    public function __construct(
        private OpenAiTextGenerator $generator,
        private AssistantQuota $quota,
        private AssistantContextBuilder $context,
        private LibbiPrompt $prompt,
        private ReadableBooks $readableBooks,
    ) {}

    /**
     * Answer a member's message and store both sides of the exchange.
     *
     * @throws InsufficientAiTokensException
     * @throws TextGenerationException
     */
    public function handle(User $user, string $message, ?AiConversation $conversation, ?Book $book, ContentLocale $locale, AssistantMode $mode = AssistantMode::Ask, ?int $chapterId = null): AiMessage
    {
        $usageDate = $this->quota->today();

        $usage = $this->quota->charge($user, $usageDate);

        try {
            return $this->answer($user, $message, $conversation, $conversation->book ?? $book, $locale, $mode, $chapterId);
        } catch (Throwable $exception) {
            $this->quota->undo($user, $usageDate, $usage);

            throw $exception;
        }
    }

    /**
     * @throws TextGenerationException
     */
    private function answer(User $user, string $message, ?AiConversation $conversation, ?Book $book, ContentLocale $locale, AssistantMode $mode, ?int $chapterId): AiMessage
    {
        $chapters = $book === null ? collect() : $this->context->chapters($book, $locale);
        $focus = $chapterId === null ? null : $chapters->firstWhere('id', $chapterId);
        // A quiz needs something to ask about.
        $mode = $mode === AssistantMode::Quiz && $chapters->isEmpty() ? AssistantMode::Ask : $mode;
        $quizNumber = $mode === AssistantMode::Quiz ? $this->answeredQuestion($conversation) : 0;

        $generated = $this->generator->generate($this->prompt->for($mode, $quizNumber), [
            ['role' => 'user', 'content' => $this->context->build($message, $user, $book, $locale, $chapters, $focus)],
            ...$this->history($conversation),
            ['role' => 'user', 'content' => $message],
        ], self::MAX_OUTPUT_TOKENS, jsonSchema: LibbiReply::schema());

        $reply = LibbiReply::fromText($generated->text);
        $asked = ['mode' => $mode, 'summary_chapter_id' => $focus?->id];

        $answered = [
            'sources' => $this->sources($reply, $chapters),
            'suggestions' => $reply->suggestions,
            'quiz' => $mode === AssistantMode::Quiz ? $this->quiz($reply, $quizNumber) : null,
            'book_slugs' => $book === null ? $this->knownSlugs($reply, $locale) : [],
        ];

        return DB::transaction(function () use ($user, $message, $conversation, $book, $generated, $reply, $asked, $answered): AiMessage {
            $conversation ??= $this->room($user, $book) ?? AiConversation::query()->create([
                'user_id' => $user->id,
                'book_id' => $book?->id,
                'title' => Str::limit($message, 100),
            ]);

            $conversation->messages()->create(['role' => 'user', 'content' => $message, ...$asked]);
            $conversation->touch();

            return $conversation->messages()->create([
                'role' => 'assistant',
                'content' => $reply->answer,
                'input_tokens' => $generated->inputTokens,
                'output_tokens' => $generated->outputTokens,
                ...$asked,
                ...$answered,
            ]);
        });
    }

    /**
     * A book has one room for each member, also when two first messages arrive together.
     */
    private function room(User $user, ?Book $book): ?AiConversation
    {
        if ($book === null) {
            return null;
        }

        User::query()->whereKey($user->id)->lockForUpdate()->first(['id']);

        return $user->aiConversations()->where('book_id', $book->id)->latest('updated_at')->latest('id')->first();
    }

    /**
     * The number of the quiz question the member is answering, or 0 when a quiz starts.
     */
    private function answeredQuestion(?AiConversation $conversation): int
    {
        $last = $conversation?->messages()->where('role', 'assistant')->latest('id')->first(['id', 'mode', 'quiz']);

        return $last?->mode === AssistantMode::Quiz && ($last->quiz['question'] ?? null) !== null ? $last->quiz['number'] : 0;
    }

    /**
     * @return array{number: int, total: int, is_correct: bool|null, question: string|null, choices: list<string>}
     */
    private function quiz(LibbiReply $reply, int $answered): array
    {
        // A hint repeats the question instead of judging an answer.
        $isHint = $answered > 0 && $reply->isCorrect === null && $reply->question !== null;
        $isOver = ! $isHint && $answered >= LibbiPrompt::QUIZ_QUESTIONS;

        return [
            'number' => $isHint ? $answered : min($answered + 1, LibbiPrompt::QUIZ_QUESTIONS),
            'total' => LibbiPrompt::QUIZ_QUESTIONS,
            'is_correct' => $answered === 0 ? null : $reply->isCorrect,
            'question' => $isOver ? null : $reply->question,
            'choices' => $isOver || $reply->question === null ? [] : $reply->choices,
        ];
    }

    /**
     * @param  Collection<int, SummaryChapter>  $chapters
     * @return list<array{chapter_id: int, position: int, title: string, summary_id: int}>
     */
    private function sources(LibbiReply $reply, Collection $chapters): array
    {
        return array_values($chapters
            ->whereIn('position', $reply->sourceChapters)
            ->take(self::MAX_SOURCES)
            ->map(fn (SummaryChapter $chapter): array => [
                'chapter_id' => $chapter->id,
                'position' => $chapter->position,
                'title' => $chapter->title,
                'summary_id' => $chapter->translation->summary_id,
            ])
            ->all());
    }

    /**
     * Only books that exist and can be opened, whatever the model answered.
     *
     * @return list<string>
     */
    private function knownSlugs(LibbiReply $reply, ContentLocale $locale): array
    {
        return $reply->bookSlugs === []
            ? []
            : array_values($this->readableBooks->query($locale)->whereIn('slug', $reply->bookSlugs)->pluck('slug')->all());
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    private function history(?AiConversation $conversation): array
    {
        if ($conversation === null) {
            return [];
        }

        return array_values($conversation->messages()
            ->latest('id')
            ->limit(self::HISTORY_MESSAGES)
            ->get(['id', 'role', 'content', 'quiz'])
            ->reverse()
            ->map(fn (AiMessage $message): array => [
                'role' => $message->role,
                'content' => implode("\n", array_filter([$message->content, $message->quiz['question'] ?? null, implode(' / ', $message->quiz['choices'] ?? [])])),
            ])
            ->all());
    }
}
