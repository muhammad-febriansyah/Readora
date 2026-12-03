<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
     * What every notification of this kind is called in the app, and in the data of its push.
     */
    public const string TYPE = 'announcement';

    /**
     * @return BelongsToMany<User, $this>
     */
    public function readers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'announcement_reads')->withPivot('read_at');
    }

    /**
     * Announcements a member can see: published, and not from before they joined.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where('published_at', '>=', $user->created_at);
    }

    /**
     * Visible announcements the member has not opened yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unreadBy(Builder $query, User $user): void
    {
        $query->visibleTo($user)->whereDoesntHave('readers', fn (Builder $query) => $query->where('users.id', $user->id));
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
