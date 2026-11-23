<?php

namespace App\Services\Ai;

readonly class GeneratedText
{
    public function __construct(
        public string $text,
        public string $model,
        public ?int $inputTokens,
        public ?int $outputTokens,
    ) {}
}
