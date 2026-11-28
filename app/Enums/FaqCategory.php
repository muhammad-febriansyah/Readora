<?php

namespace App\Enums;

enum FaqCategory: string
{
    case General = 'general';
    case Membership = 'membership';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Umum',
            self::Membership => 'Membership',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $category): array => ['value' => $category->value, 'label' => $category->label()], self::cases());
    }
}
