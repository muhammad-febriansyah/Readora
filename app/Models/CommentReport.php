<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $book_comment_id
 * @property int $user_id
 * @property string $reason
 */
#[Fillable(['book_comment_id', 'user_id', 'reason'])]
class CommentReport extends Model {}
