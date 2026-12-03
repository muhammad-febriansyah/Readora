<?php

use App\Enums\ContentLocale;
use App\Enums\SummaryWritingStyle;

test('every writing style has an instruction for every content language', function (SummaryWritingStyle $style) {
    foreach (ContentLocale::cases() as $locale) {
        expect($style->instruction($locale))->toBeString()->not->toBeEmpty();
    }
})->with(SummaryWritingStyle::cases());
