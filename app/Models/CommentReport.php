<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $book_comment_id
 * @property int $user_id
 * @property string $reason
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
#[Fillable(['book_comment_id', 'user_id', 'reason'])]
class CommentReport extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
