<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member says an answer of Libbi is wrong or inappropriate.
 *
 * @property int $id
 * @property int $ai_message_id
 * @property int $user_id
 * @property string $reason
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property-read AiMessage $message
 * @property-read User $user
 */
#[Fillable(['ai_message_id', 'user_id', 'reason', 'note'])]
class AiMessageReport extends Model
{
    public const array REASONS = ['wrong', 'inappropriate', 'unhelpful', 'other'];

    /**
     * @return BelongsTo<AiMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'ai_message_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
