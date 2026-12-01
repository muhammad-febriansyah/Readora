<?php

namespace App\Enums;

/**
 * AI features in the app that deduct tokens when used.
 */
enum AiFeature: string
{
    case AssistantMessage = 'assistant_message';
    case DeepDive = 'deep_dive';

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
            self::DeepDive => 'Dipotong sekali untuk membuka satu Deep Dive, lalu bisa dibaca lagi. Isi 0 supaya gratis untuk member.',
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
