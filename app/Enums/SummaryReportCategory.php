<?php

namespace App\Enums;

enum SummaryReportCategory: string
{
    case Typo = 'typo';
    case Inaccurate = 'inaccurate';
    case Incomplete = 'incomplete';
    case Translation = 'translation';
    case Audio = 'audio';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Typo => 'Salah ketik',
            self::Inaccurate => 'Isi tidak akurat',
            self::Incomplete => 'Isi kurang lengkap',
            self::Translation => 'Terjemahan',
            self::Audio => 'Audio',
            self::Other => 'Lainnya',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
