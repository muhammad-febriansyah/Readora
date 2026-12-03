<?php

namespace App\Services;

use App\Enums\BookAccessLevel;
use App\Models\Book;
use App\Models\SummaryChapter;
use App\Models\User;

class ContentAccess
{
    public function __construct(private ReadableBooks $readableBooks) {}

    /**
     * Whether this reader may open the full text and audio of a book.
     */
    public function canReadFull(?User $user, Book $book): bool
    {
        if ($book->access_level === BookAccessLevel::Free) {
            return true;
        }

        if ($user === null || ! $user->isActive()) {
            return false;
        }

        return $user->isAdmin() || $user->hasActiveMembership();
    }

    /**
     * Whether this reader may interact with a chapter: published content they can see.
     */
    public function canUseChapter(User $user, SummaryChapter $chapter): bool
    {
        $chapter->loadMissing('translation:id,summary_id,status', 'translation.summary:id,book_id', 'translation.summary.book:id,status,access_level');

        $translation = $chapter->translation;
        $book = $translation->summary->book;

        if (! $this->readableBooks->isOpenTranslation($translation) || ! $this->readableBooks->canOpen($book)) {
            return false;
        }

        if ($this->canReadFull($user, $book)) {
            return true;
        }

        return $translation->chapters()->orderBy('position')->value('id') === $chapter->id;
    }
}
