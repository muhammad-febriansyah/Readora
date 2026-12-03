<?php

namespace App\Services\Ai;

use Exception;

/**
 * The member has neither quota nor enough tokens for an AI feature.
 */
class InsufficientAiTokensException extends Exception
{
    public function __construct(public readonly int $tokenCost)
    {
        parent::__construct('Not enough AI tokens.');
    }
}
