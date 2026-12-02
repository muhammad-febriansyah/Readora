<?php

namespace App\Enums;

/**
 * AI features in the app. Only the charged ones deduct tokens; the rest stay for older token history.
 */
enum AiFeature: string
{
    case AssistantMessage = 'assistant_message';
    case DeepDive = 'deep_dive';

    /**
     * Features that deduct tokens. Deep Dive is free for members.
     *
     * @return list<self>
     */
    public static function charged(): array
    {
        return [self::AssistantMessage];
    }

    public function label(): string
    {
        return match ($this) {
            self::AssistantMessage => 'Chat Libbi',
            self::DeepDive => 'Deep Dive',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::AssistantMessage => 'Dipotong per pesan setelah kuota harian member habis. Isi 0 supaya Libbi hanya memakai kuota harian.',
            self::DeepDive => 'Gratis untuk member.',
        };
    }

    /**
     * Tokens deducted until an admin changes it.
     */
    public function defaultTokenCost(): int
    {
        return match ($this) {
            self::AssistantMessage => 1,
            self::DeepDive => 0,
        };
    }
}
