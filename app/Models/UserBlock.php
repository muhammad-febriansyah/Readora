<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $blocked_user_id
 * @property Carbon|null $created_at
 * @property-read User $blockedUser
 */
#[Fillable(['user_id', 'blocked_user_id'])]
class UserBlock extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function blockedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_user_id');
    }
}
