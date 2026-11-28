<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Caches the leaderboard rankings for a minute. New finishes may show up to a few minutes late,
 * but a member who hides themselves, is renamed, or is deactivated drops out at once through flush().
 */
class LeaderboardCache
{
    private const string VERSION_KEY = 'leaderboard-cache-version';

    /**
     * Fresh for a minute, then served stale for up to five while it refreshes in the background.
     */
    private const array TTL = [60, 300];

    /**
     * @param  Closure(): list<array{id: int, name: string, finished_count: int}>  $callback
     * @return list<array{id: int, name: string, finished_count: int}>
     */
    public function remember(string $period, Closure $callback): array
    {
        $weekStart = now()->startOfWeek()->toDateString();

        return Cache::flexible("leaderboard:{$this->version()}:{$period}:{$weekStart}", self::TTL, $callback);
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
