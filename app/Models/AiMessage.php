<?php

namespace App\Models;

use App\Enums\AssistantMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $ai_conversation_id
 * @property string $role
 * @property string $content
 * @property AssistantMode|null $mode
 * @property int|null $summary_chapter_id The chapter the message is about, or null for the whole book.
 * @property list<array{chapter_id: int, position: int, title: string, summary_id: int}>|null $sources
 * @property list<string>|null $suggestions
 * @property array{number: int, total: int, is_correct: bool|null, question: string|null, choices: list<string>}|null $quiz
 * @property list<string>|null $book_slugs Books Libbi recommends.
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AiConversation $conversation
 */
#[Fillable(['ai_conversation_id', 'role', 'content', 'mode', 'summary_chapter_id', 'sources', 'suggestions', 'quiz', 'book_slugs', 'input_tokens', 'output_tokens'])]
class AiMessage extends Model
{
    /**
     * @return BelongsTo<AiConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id');
    }

    /**
     * @return HasMany<AiMessageReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(AiMessageReport::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => AssistantMode::class,
            'sources' => 'array',
            'suggestions' => 'array',
            'quiz' => 'array',
            'book_slugs' => 'array',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
        ];
    }
}
