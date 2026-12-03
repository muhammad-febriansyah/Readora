<?php

namespace App\Enums;

enum SummaryWritingStyle: string
{
    case Casual = 'casual';
    case SemiFormal = 'semi_formal';
    case Formal = 'formal';
    case Storytelling = 'storytelling';
    case Inspirational = 'inspirational';

    public function label(): string
    {
        return match ($this) {
            self::Casual => 'Santai',
            self::SemiFormal => 'Semi-formal',
            self::Formal => 'Formal',
            self::Storytelling => 'Bercerita',
            self::Inspirational => 'Inspiratif',
        };
    }

    /**
     * How the summary should address the reader, written for the AI in English.
     */
    public function instruction(ContentLocale $locale): string
    {
        return match ([$this, $locale]) {
            [self::Casual, ContentLocale::Indonesian] => 'Write in relaxed, conversational Indonesian like a friend explaining the book over coffee. Address the reader as "kamu". Use everyday spoken forms naturally, such as "nggak", "bikin", "kayak", "udah", "aja", "banget", and short, direct sentences; avoid stiff formal words such as "menuntut", "sebaliknya", "yakni", or "merupakan" when a spoken word works. Keep it clear and never crude or full of slang.',
            [self::SemiFormal, ContentLocale::Indonesian] => 'Write in warm, semi-formal standard Indonesian. Address the reader as "kamu" or "Anda" consistently (prefer "kamu"), avoid slang, and keep sentences clear.',
            [self::Formal, ContentLocale::Indonesian] => 'Write in formal, standard Indonesian (bahasa baku) suited to business, academic, or health topics. Address the reader as "Anda" consistently, avoid slang and casual particles, and keep a precise, professional tone.',
            [self::Storytelling, ContentLocale::Indonesian] => 'Write in warm, narrative Indonesian. Open each chapter with a short story, scene, or concrete example from the book, then draw out the lesson. Address the reader as "kamu". Keep it flowing and pleasant to listen to, without inventing events the book does not describe.',
            [self::Inspirational, ContentLocale::Indonesian] => 'Write in energetic, motivating Indonesian. Address the reader as "kamu", emphasise why each idea matters for their life, and close each chapter with a clear, practical call to action. Stay sincere and avoid hype or exaggerated promises.',
            [self::Casual, ContentLocale::Malay] => 'Write in relaxed, conversational Malaysian Malay (Bahasa Melayu Malaysia, not Indonesian). Address the reader as "anda" or "awak" consistently. Use Malaysian vocabulary and spelling.',
            [self::SemiFormal, ContentLocale::Malay] => 'Write in clear, semi-formal Malaysian Malay (Bahasa Melayu Malaysia, not Indonesian). Address the reader as "anda". Use Malaysian vocabulary and spelling.',
            [self::Formal, ContentLocale::Malay] => 'Write in formal, standard Malaysian Malay (Bahasa Melayu Malaysia, not Indonesian) with a precise, professional tone. Address the reader as "anda". Use Malaysian vocabulary and spelling.',
            [self::Storytelling, ContentLocale::Malay] => 'Write in warm, narrative Malaysian Malay (Bahasa Melayu Malaysia, not Indonesian). Open each chapter with a short story, scene, or concrete example from the book, then draw out the lesson, without inventing events the book does not describe. Address the reader as "anda". Use Malaysian vocabulary and spelling.',
            [self::Inspirational, ContentLocale::Malay] => 'Write in energetic, motivating Malaysian Malay (Bahasa Melayu Malaysia, not Indonesian). Address the reader as "anda", emphasise why each idea matters, and close each chapter with a clear, practical call to action, without hype. Use Malaysian vocabulary and spelling.',
            [self::Casual, ContentLocale::English] => 'Write in relaxed, conversational English, addressing the reader as "you", like a friend explaining the book.',
            [self::SemiFormal, ContentLocale::English] => 'Write in clear, warm, semi-formal English, addressing the reader as "you".',
            [self::Formal, ContentLocale::English] => 'Write in formal, precise English suited to business, academic, or health topics. Address the reader as "you", avoid slang and contractions, and keep a professional tone.',
            [self::Storytelling, ContentLocale::English] => 'Write in warm, narrative English addressing the reader as "you". Open each chapter with a short story, scene, or concrete example from the book, then draw out the lesson, without inventing events the book does not describe.',
            [self::Inspirational, ContentLocale::English] => 'Write in energetic, motivating English addressing the reader as "you". Emphasise why each idea matters and close each chapter with a clear, practical call to action, without hype or exaggerated promises.',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $style): array => ['value' => $style->value, 'label' => $style->label()], self::cases());
    }
}
