<?php

namespace App\Enums;

enum ContentLocale: string
{
    case Indonesian = 'id';
    case English = 'en';
    case Malay = 'ms';

    public function label(): string
    {
        return match ($this) {
            self::Indonesian => 'Indonesia',
            self::English => 'English',
            self::Malay => 'Melayu',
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
