<?php

namespace App\Services\Ai;

/**
 * What Libbi answered, read from the JSON the model returns.
 */
readonly class LibbiReply
{
    private const int MAX_SUGGESTIONS = 3;

    private const int MAX_CHOICES = 4;

    /**
     * @param  list<int>  $sourceChapters  Positions of the chapters the answer comes from.
     * @param  list<string>  $suggestions
     * @param  list<string>  $bookSlugs
     * @param  list<string>  $choices
     */
    public function __construct(
        public string $answer,
        public array $sourceChapters = [],
        public array $suggestions = [],
        public array $bookSlugs = [],
        public ?bool $isCorrect = null,
        public ?string $question = null,
        public array $choices = [],
    ) {}

    /**
     * The JSON schema the model must follow.
     *
     * @return array{name: string, schema: array<string, mixed>}
     */
    public static function schema(): array
    {
        $texts = ['type' => 'array', 'items' => ['type' => 'string']];

        return [
            'name' => 'libbi_reply',
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'answer' => ['type' => 'string'],
                    'source_chapters' => ['type' => 'array', 'items' => ['type' => 'integer']],
                    'suggestions' => $texts,
                    'book_slugs' => $texts,
                    'is_correct' => ['type' => ['boolean', 'null']],
                    'question' => ['type' => ['string', 'null']],
                    'choices' => $texts,
                ],
                'required' => ['answer', 'source_chapters', 'suggestions', 'book_slugs', 'is_correct', 'question', 'choices'],
                'additionalProperties' => false,
            ],
        ];
    }

    /**
     * Text that is not the expected JSON is the answer itself.
     */
    public static function fromText(string $text): self
    {
        $data = json_decode($text, true);

        if (! is_array($data) || ! is_string($data['answer'] ?? null) || trim($data['answer']) === '') {
            return new self(answer: $text);
        }

        $question = $data['question'] ?? null;

        return new self(
            answer: trim($data['answer']),
            sourceChapters: array_values(array_unique(array_filter((array) ($data['source_chapters'] ?? []), is_int(...)))),
            suggestions: self::texts($data['suggestions'] ?? [], self::MAX_SUGGESTIONS),
            bookSlugs: self::texts($data['book_slugs'] ?? [], self::MAX_CHOICES),
            isCorrect: is_bool($data['is_correct'] ?? null) ? $data['is_correct'] : null,
            question: is_string($question) && trim($question) !== '' ? trim($question) : null,
            choices: self::texts($data['choices'] ?? [], self::MAX_CHOICES),
        );
    }

    /**
     * @return list<string>
     */
    private static function texts(mixed $values, int $limit): array
    {
        $texts = array_filter((array) $values, fn (mixed $value): bool => is_string($value) && trim($value) !== '');

        return array_slice(array_values(array_unique(array_map(trim(...), $texts))), 0, $limit);
    }
}
