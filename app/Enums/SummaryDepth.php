<?php

namespace App\Enums;

/**
 * How long each chapter of a text-only summary is.
 */
enum SummaryDepth: string
{
    case Concise = 'concise';
    case Standard = 'standard';
    case Deep = 'deep';

    public function label(): string
    {
        return match ($this) {
            self::Concise => 'Ringkas',
            self::Standard => 'Sedang',
            self::Deep => 'Mendalam',
        };
    }

    public function wordsPerChapter(): int
    {
        return match ($this) {
            self::Concise => 150,
            self::Standard => 250,
            self::Deep => 400,
        };
    }

    /**
     * @return list<array{value: string, label: string, words: int}>
     */
    public static function options(): array
    {
        return array_map(fn (self $depth): array => ['value' => $depth->value, 'label' => $depth->label(), 'words' => $depth->wordsPerChapter()], self::cases());
    }
}
