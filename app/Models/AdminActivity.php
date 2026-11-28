<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A change an admin made through the admin panel.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string $method
 * @property string $path
 * @property array<string, int|string>|null $subject
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'action', 'method', 'path', 'subject', 'ip_address', 'user_agent', 'created_at'])]
class AdminActivity extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['subject' => 'array', 'created_at' => 'datetime'];
    }
}
