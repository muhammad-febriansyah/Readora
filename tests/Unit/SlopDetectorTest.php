<?php

use App\Enums\ContentLocale;
use App\Services\Ai\SlopDetector;

test('it finds stock phrases and templates regardless of case and apostrophe style', function (ContentLocale $locale, string $text, array $expected) {
    expect((new SlopDetector)->find($text, $locale))->toBe($expected);
})->with([
    'indonesian phrase and template' => [ContentLocale::Indonesian, 'Mari Kita Selami ide ini. Ini bukan sekadar kebiasaan, melainkan sistem.', ['mari kita selami', 'bukan sekadar …, melainkan …']],
    'english curly apostrophe' => [ContentLocale::English, 'In today’s fast-paced world, we delve deeper.', ['delve', 'in today\'s fast-paced world']],
    'malay phrase' => [ContentLocale::Malay, 'Tidak dapat dinafikan, tabiat kecil penting.', ['tidak dapat dinafikan']],
    'clean text' => [ContentLocale::Indonesian, 'Clear menyebut sistem lebih penting daripada tujuan.', []],
]);

test('every banned phrase is listed for the writer', function () {
    expect((new SlopDetector)->bannedPhrases(ContentLocale::Indonesian))->toContain('di era modern ini', 'bukan sekadar …, melainkan …');
});
