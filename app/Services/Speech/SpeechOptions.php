<?php

namespace App\Services\Speech;

use SensitiveParameter;

readonly class SpeechOptions
{
    public function __construct(
        #[SensitiveParameter] public string $apiKey,
        public string $model,
        public string $voice,
        public string $languageName,
        public ?string $style = null,
        public ?string $organization = null,
        public ?string $project = null,
    ) {}
}
