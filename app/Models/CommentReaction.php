<?php

namespace App\Models;

use App\Enums\CommentReactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $book_comment_id
 * @property int $user_id
 * @property CommentReactionType $type
 */
#[Fillable(['book_comment_id', 'user_id', 'type'])]
class CommentReaction extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => CommentReactionType::class];
    }
}
