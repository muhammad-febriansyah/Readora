<?php

namespace App\Enums;

enum ContentPageType: string
{
    case Page = 'page';
    case Blog = 'blog';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'Halaman',
            self::Blog => 'Blog',
        };
    }
}
