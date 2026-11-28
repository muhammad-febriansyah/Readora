<?php

namespace App\Services\Ai;

use App\Enums\ContentLocale;

/**
 * Finds stock phrases that make AI-written summaries sound generic.
 */
class SlopDetector
{
    /**
     * Phrases the writer is told to avoid, per language.
     *
     * @var array<string, list<string>>
     */
    private const array PHRASES = [
        'id' => [
            'di era modern ini',
            'di era digital ini',
            'di dunia yang serba cepat',
            'mari kita selami',
            'mari kita bahas',
            'mari kita mulai',
            'tidak dapat dipungkiri',
            'tak dapat dipungkiri',
            'dalam bab ini',
            'pada bab ini',
            'seperti yang telah kita lihat',
            'penting untuk dicatat',
            'penting untuk diingat',
            'kunci utamanya adalah',
            'membuka potensi',
            'mengubah permainan',
            'game changer',
            'kesimpulannya',
        ],
        'en' => [
            'delve',
            'in today\'s fast-paced world',
            'in today\'s world',
            'let\'s dive in',
            'dive into',
            'game-changer',
            'game changer',
            'unlock your potential',
            'unlock the secrets',
            'it\'s important to note',
            'it is important to note',
            'in this chapter',
            'embark on a journey',
            'navigate the complexities',
            'a testament to',
            'tapestry',
            'in conclusion',
        ],
        'ms' => [
            'di era moden ini',
            'dalam dunia yang serba pantas',
            'mari kita selami',
            'mari kita terokai',
            'tidak dapat dinafikan',
            'dalam bab ini',
            'penting untuk diingat',
            'membuka potensi',
            'pengubah permainan',
            'kesimpulannya',
        ],
    ];

    /**
     * Contrast templates that are overused by language models, per language.
     *
     * @var array<string, array<string, string>>
     */
    private const array PATTERNS = [
        'id' => ['bukan sekadar …, melainkan …' => '/\bbukan sekadar\b[^.!?]{0,80}\b(melainkan|tetapi|tapi)\b/iu'],
        'en' => ['it\'s not just …, it\'s …' => '/\b(it\'s|it is) not just\b[^.!?]{0,80}\b(it\'s|it is|but)\b/iu'],
        'ms' => ['bukan sekadar …, tetapi …' => '/\bbukan sekadar\b[^.!?]{0,80}\b(tetapi|malah)\b/iu'],
    ];

    /**
     * Phrases and templates to list in the writer's instructions.
     *
     * @return list<string>
     */
    public function bannedPhrases(ContentLocale $locale): array
    {
        return [...self::PHRASES[$locale->value] ?? [], ...array_keys(self::PATTERNS[$locale->value] ?? [])];
    }

    /**
     * The banned phrases and templates found in the text, each listed once.
     *
     * @return list<string>
     */
    public function find(string $text, ContentLocale $locale): array
    {
        $text = mb_strtolower(str_replace(['’', '‘'], '\'', $text));

        $phrases = array_filter(
            self::PHRASES[$locale->value] ?? [],
            fn (string $phrase): bool => preg_match('/\b'.preg_quote($phrase, '/').'/u', $text) === 1,
        );

        $templates = array_keys(array_filter(
            self::PATTERNS[$locale->value] ?? [],
            fn (string $pattern): bool => preg_match($pattern, $text) === 1,
        ));

        return array_values([...$phrases, ...$templates]);
    }
}
