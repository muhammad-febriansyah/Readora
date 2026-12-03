<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Caches catalog reads (categories, counts, related books, plans) under a shared version.
 *
 * Any change to books, summaries, categories, authors, or plans calls flush(), which moves every
 * key to a new version, so readers never see stale catalog data after an edit.
 */
class CatalogCache
{
    private const string VERSION_KEY = 'catalog-cache-version';

    /**
     * Fresh for 10 minutes, then served stale for up to an hour while it refreshes in the background.
     */
    private const array TTL = [600, 3600];

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @param  array{0: int, 1: int}  $ttl  Seconds fresh, then seconds served stale while it refreshes.
     * @return TValue
     */
    public function remember(string $key, Closure $callback, array $ttl = self::TTL): mixed
    {
        return Cache::flexible("catalog:{$this->version()}:{$key}", $ttl, $callback);
    }

    /**
     * Invalidate every cached catalog read.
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
