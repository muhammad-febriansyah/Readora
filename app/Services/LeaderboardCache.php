<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Caches the leaderboard rankings for a minute. New finishes may show up to a few minutes late,
 * but a member who hides themselves, is renamed, changes their photo, or is deactivated is updated at once through flush().
 */
class LeaderboardCache
{
    private const string VERSION_KEY = 'leaderboard-cache-version';

    /**
     * Changes when the cached rows get new fields, so copies without them are never read.
     */
    private const string ROW_SHAPE = 'v2';

    /**
     * Fresh for a minute, then served stale for up to five while it refreshes in the background.
     */
    private const array TTL = [60, 300];

    /**
     * @param  Closure(): list<array{id: int, name: string, avatar_url: string|null, finished_count: int}>  $callback
     * @return list<array{id: int, name: string, avatar_url: string|null, finished_count: int}>
     */
    public function remember(string $period, Closure $callback): array
    {
        $weekStart = now()->startOfWeek()->toDateString();

        return Cache::flexible('leaderboard:'.self::ROW_SHAPE.":{$this->version()}:{$period}:{$weekStart}", self::TTL, $callback);
    }

    /**
     * Drop every cached ranking.
     */
    public function flush(): void
    {
        Cache::memo()->forever(self::VERSION_KEY, (string) Str::ulid());
    }

    private function version(): string
    {
        return (string) Cache::memo()->rememberForever(self::VERSION_KEY, fn (): string => (string) Str::ulid());
    }
}
