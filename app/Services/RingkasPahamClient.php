<?php

namespace App\Services;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Read-only client for the public RingkasPaham book catalog (Supabase PostgREST).
 */
class RingkasPahamClient
{
    /**
     * The only columns we are allowed to read from the remote `books` table.
     *
     * @var list<string>
     */
    public const array CATALOG_COLUMNS = [
        'slug',
        'title',
        'author',
        'main_category',
        'sub_category',
        'rating',
        'rating_count',
        'is_featured',
        'is_popular',
        'tags',
        'tier',
        'created_at',
    ];

    /**
     * Columns needed to find and download book covers.
     *
     * @var list<string>
     */
    public const array COVER_COLUMNS = ['slug', 'cover_image_url'];

    public const int TIMEOUT_SECONDS = 30;

    public const int MAX_ATTEMPTS = 3;

    public const int RETRY_BACKOFF_MILLISECONDS = 2000;

    public const int COVER_CONNECT_TIMEOUT_SECONDS = 5;

    public const string PUBLIC_STORAGE_PATH = '/storage/v1/object/public/';

    public function __construct(
        #[Config('services.ringkaspaham.url')] private ?string $baseUrl,
        #[Config('services.ringkaspaham.anon_key')] private ?string $anonKey,
    ) {}

    /**
     * Fetch one page of published catalog metadata ordered by slug.
     *
     * @param  list<string>  $columns
     * @return list<array<string, mixed>>
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function fetchBooks(int $limit, int $offset, array $columns = self::CATALOG_COLUMNS): array
    {
        if (blank($this->baseUrl) || blank($this->anonKey)) {
            throw new RuntimeException('RingkasPaham URL or anon key is not configured (RINGKASPAHAM_URL, RINGKASPAHAM_ANON_KEY).');
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withHeaders(['apikey' => $this->anonKey])
                ->withToken($this->anonKey)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->retry(self::MAX_ATTEMPTS, self::RETRY_BACKOFF_MILLISECONDS, $this->shouldRetry(...))
                ->get('books', [
                    'select' => implode(',', $columns),
                    'published' => 'eq.true',
                    'order' => 'slug.asc',
                    'limit' => $limit,
                    'offset' => $offset,
                ]);
        } catch (Throwable $exception) {
            Log::error('RingkasPaham books request failed.', [
                'limit' => $limit,
                'offset' => $offset,
                'status' => $exception instanceof RequestException ? $exception->response->status() : null,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $rows = $response->json();

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new RuntimeException('RingkasPaham returned an unexpected payload for books.');
        }

        return $rows;
    }

    /**
     * Fetch the detailed content payload for a single book slug via the public RPC.
     *
     * @return array<string, mixed>
     *
     * @throws RequestException|ConnectionException|RuntimeException
     */
    public function fetchBookContent(string $slug): array
    {
        if (blank($this->baseUrl) || blank($this->anonKey)) {
            throw new RuntimeException('RingkasPaham URL or anon key is not configured (RINGKASPAHAM_URL, RINGKASPAHAM_ANON_KEY).');
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withHeaders(['apikey' => $this->anonKey])
                ->withToken($this->anonKey)
                ->acceptJson()
                ->asJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->retry(self::MAX_ATTEMPTS, self::RETRY_BACKOFF_MILLISECONDS, $this->shouldRetry(...))
                ->post('rpc/get_book_content', ['p_slug' => $slug]);
        } catch (Throwable $exception) {
            Log::error('RingkasPaham book content request failed.', [
                'slug' => $slug,
                'status' => $exception instanceof RequestException ? $exception->response->status() : null,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('RingkasPaham returned an unexpected payload for book content.');
        }

        return $payload;
    }

    /**
     * Download several covers concurrently, keyed by the same keys as `$urls`.
     *
     * @param  array<int, string>  $urls
     * @return array<int, Response|Throwable>
     */
    public function fetchCovers(array $urls): array
    {
        return Http::pool(function (Pool $pool) use ($urls): void {
            foreach ($urls as $key => $url) {
                $pool->as((string) $key)
                    ->connectTimeout(self::COVER_CONNECT_TIMEOUT_SECONDS)
                    ->timeout(self::TIMEOUT_SECONDS)
                    ->withoutRedirecting()
                    ->get($url);
            }
        }, concurrency: max(1, count($urls)));
    }

    /**
     * Covers may only come from the public storage of the configured RingkasPaham project.
     */
    public function isTrustedCoverUrl(string $url): bool
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? null) === 'https'
            && ! isset($parts['user'], $parts['pass'])
            && ! isset($parts['port'])
            && filled($this->baseUrl)
            && ($parts['host'] ?? null) === parse_url($this->baseUrl, PHP_URL_HOST)
            && str_starts_with($parts['path'] ?? '', self::PUBLIC_STORAGE_PATH)
            && ! str_contains($parts['path'] ?? '', '..');
    }

    /**
     * Retry only on transient failures: connection errors, rate limiting, and server errors.
     */
    private function shouldRetry(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return true;
        }

        return $exception instanceof RequestException
            && ($exception->response->serverError() || $exception->response->tooManyRequests());
    }
}
