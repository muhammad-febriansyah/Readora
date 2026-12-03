<?php

namespace App\Services;

use App\Enums\NarrationStyle;
use App\Enums\SummaryWritingStyle;

/**
 * How a book is written and read aloud, picked from its category: business books are explained,
 * stories are told, personal growth is talked through like a friend, and health books stay calm.
 */
readonly class SummaryTheme
{
    /**
     * Category keywords per theme, checked in this order. Category names are in English.
     *
     * @var array<string, list<string>>
     */
    private const array KEYWORDS = [
        'story' => ['fiction', 'literature', 'biography', 'memoir', 'culture', 'history'],
        'business' => ['business', 'career', 'money', 'finance', 'investing', 'economics', 'marketing', 'management'],
        'calm' => ['meditation', 'spiritual', 'mindfulness'],
        'science' => ['science', 'technology', 'health', 'psychology'],
    ];

    public function __construct(public string $name, public SummaryWritingStyle $writingStyle, public NarrationStyle $narrationStyle) {}

    public static function forCategory(?string $category): self
    {
        $category = strtolower((string) $category);

        foreach (self::KEYWORDS as $theme => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($category, $keyword)) {
                    return self::named($theme);
                }
            }
        }

        return self::named('personal');
    }

    private static function named(string $theme): self
    {
        return match ($theme) {
            'story' => new self('story', SummaryWritingStyle::Storytelling, NarrationStyle::Storyteller),
            'business' => new self('business', SummaryWritingStyle::SemiFormal, NarrationStyle::Teacher),
            'calm' => new self('calm', SummaryWritingStyle::SemiFormal, NarrationStyle::Calm),
            'science' => new self('science', SummaryWritingStyle::SemiFormal, NarrationStyle::Teacher),
            default => new self('personal', SummaryWritingStyle::Casual, NarrationStyle::Warm),
        };
    }
}
