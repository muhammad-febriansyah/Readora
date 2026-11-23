<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property array<string, string|null> $title
 * @property array<string, string|null> $body
 * @property string|null $link_url
 * @property int|null $created_by
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 */
#[Fillable(['title', 'body', 'link_url', 'created_by', 'published_at'])]
class Announcement extends Model
{
    /**
     * @return BelongsToMany<User, $this>
     */
    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_reads')->withPivot('read_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'body' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
