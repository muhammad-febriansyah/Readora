<?php

namespace App\Enums;

/**
 * How the narrator reads a summary aloud.
 */
enum NarrationStyle: string
{
    case Warm = 'warm';
    case Energetic = 'energetic';
    case Calm = 'calm';
    case Teacher = 'teacher';
    case Storyteller = 'storyteller';

    public function label(): string
    {
        return match ($this) {
            self::Warm => 'Hangat & bersahabat',
            self::Energetic => 'Energik',
            self::Calm => 'Tenang & pelan',
            self::Teacher => 'Seperti guru menjelaskan',
            self::Storyteller => 'Bercerita',
        };
    }

    /**
     * Narration direction for the speech model, written in English.
     */
    public function instruction(): string
    {
        return match ($this) {
            self::Warm => 'Warm, friendly, and conversational, like a friend sharing a good book. Natural pace.',
            self::Energetic => 'Upbeat and energetic with lively intonation, while keeping every word clear. Slightly faster pace.',
            self::Calm => 'Calm, relaxed, and soothing. Slower pace with gentle pauses between ideas.',
            self::Teacher => 'Clear and explanatory, like a good teacher. Emphasise key terms and pause briefly after important points.',
            self::Storyteller => 'Expressive storyteller voice with varied intonation that brings examples and stories to life.',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $style): array => ['value' => $style->value, 'label' => $style->label()], self::cases());
    }
}
