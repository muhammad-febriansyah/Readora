<?php

namespace App\Enums;

/**
 * How a member and Libbi talk about a book.
 */
enum AssistantMode: string
{
    case Ask = 'ask';
    case Apply = 'apply';
    case Quiz = 'quiz';
    case Debate = 'debate';
}
