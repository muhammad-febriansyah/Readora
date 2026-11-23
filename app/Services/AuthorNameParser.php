<?php

namespace App\Services;

class AuthorNameParser
{
    /**
     * Suffixes that follow a comma but belong to the previous name.
     *
     * @var list<string>
     */
    private const array NAME_SUFFIXES = ['jr', 'sr', 'ii', 'iii', 'iv', 'phd', 'md', 'dds'];

    /**
     * Split free text such as "A, B & C" into individual author names.
     *
     * @return list<string>
     */
    public function parse(string $value): array
    {
        $names = [];

        foreach (preg_split('/\s*(?:,|&)\s*/u', trim($value)) ?: [] as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            if ($names !== [] && in_array(strtolower(str_replace('.', '', $part)), self::NAME_SUFFIXES, true)) {
                $names[array_key_last($names)] .= ", {$part}";

                continue;
            }

            if (! in_array($part, $names, true)) {
                $names[] = $part;
            }
        }

        return $names;
    }

    /**
     * Join author names back into display text.
     *
     * @param  list<string>  $names
     */
    public function format(array $names): string
    {
        if (count($names) < 2) {
            return $names[0] ?? '';
        }

        $lastName = array_pop($names);

        return implode(', ', $names)." & {$lastName}";
    }
}
