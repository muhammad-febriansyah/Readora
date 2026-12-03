<?php

namespace App\Enums;

/**
 * Built-in OpenAI voices an editor can pick for a book's narration.
 */
enum NarrationVoice: string
{
    case Marin = 'marin';
    case Cedar = 'cedar';
    case Coral = 'coral';
    case Sage = 'sage';
    case Shimmer = 'shimmer';
    case Alloy = 'alloy';
    case Ash = 'ash';
    case Ballad = 'ballad';
    case Echo = 'echo';
    case Verse = 'verse';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * A rough impression of the voice to help editors choose.
     */
    public function description(): string
    {
        return match ($this) {
            self::Marin => 'Perempuan, jernih dan natural',
            self::Cedar => 'Laki-laki, hangat dan natural',
            self::Coral => 'Perempuan, ceria',
            self::Sage => 'Perempuan, tenang',
            self::Shimmer => 'Perempuan, lembut',
            self::Alloy => 'Netral, rata',
            self::Ash => 'Laki-laki, tegas',
            self::Ballad => 'Laki-laki, ekspresif',
            self::Echo => 'Laki-laki, ringan',
            self::Verse => 'Laki-laki, dinamis',
        };
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $voice): array => ['value' => $voice->value, 'label' => $voice->label(), 'description' => $voice->description()], self::cases());
    }
}
