<?php

namespace App\Services\Speech;

use RuntimeException;

class SpeechSynthesisException extends RuntimeException
{
    /**
     * Provider errors can echo part of the API key, so it is removed before the message is stored.
     */
    public static function fromProvider(string $message): self
    {
        $safeMessage = preg_replace('/sk-[A-Za-z0-9_*.\-]+/', '[API key]', $message) ?? 'Permintaan ke OpenAI gagal.';

        return new self('OpenAI: '.mb_substr($safeMessage, 0, 300));
    }
}
