<?php

namespace App\Enums;

/**
 * Reactions are stored by name, because the database compares different emoji as equal.
 */
enum CommentReactionType: string
{
    case Love = 'love';
    case Adore = 'adore';
    case Clap = 'clap';
    case Moved = 'moved';
    case Fire = 'fire';
    case Idea = 'idea';

    public function emoji(): string
    {
        return match ($this) {
            self::Love => '❤️',
            self::Adore => '😍',
            self::Clap => '👏',
            self::Moved => '🥹',
            self::Fire => '🔥',
            self::Idea => '💡',
        };
    }
}
