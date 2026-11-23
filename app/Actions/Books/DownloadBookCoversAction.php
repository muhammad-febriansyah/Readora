<?php

namespace App\Actions\Books;

use App\Models\Book;
use App\Services\RingkasPahamClient;
use Closure;
use finfo;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

class DownloadBookCoversAction
{
    public const int BATCH_SIZE = 5;

    public const int CATALOG_PAGE_SIZE = 100;

    public const int SECONDS_BETWEEN_BATCHES = 1;

    public const int MAX_COVER_BYTES = 10 * 1024 * 1024;

    public const string DISK = 'public';

    /**
     * Only raster formats are stored because the public disk serves these files directly.
     *
     * @var array<string, string>
     */
    private const array EXTENSIONS_BY_MIME_TYPE = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private RingkasPahamClient $client) {}

    /**
     * Download every cover that is missing locally or changed upstream.
     *
     * Failed covers stay pending and are retried on the next run.
     *
     * @param  (Closure(int $processed): void)|null  $onBatch
     * @return array{pending: int, downloaded: int, failed: int, duration_seconds: float}
     */
    public function handle(?Closure $onBatch = null): array
    {
        $startedAt = now();
        $pendingCovers = $this->pendingCovers();
        $downloaded = 0;
        $failed = 0;

        foreach ($pendingCovers->chunk(self::BATCH_SIZE)->values() as $batchIndex => $covers) {
            if ($batchIndex > 0) {
                Sleep::sleep(self::SECONDS_BETWEEN_BATCHES);
            }

            $trustedUrls = $covers
                ->filter(fn (array $cover): bool => $this->client->isTrustedCoverUrl($cover['url']))
                ->mapWithKeys(fn (array $cover): array => [$cover['book']->id => $cover['url']])
                ->all();
            $responses = $trustedUrls === [] ? [] : $this->client->fetchCovers($trustedUrls);

            foreach ($covers as $cover) {
                if ($this->storeCover($cover['book'], $cover['url'], $responses[$cover['book']->id] ?? null)) {
                    $downloaded++;
                } else {
                    $failed++;
                }
            }

            if ($onBatch !== null) {
                $onBatch($covers->count());
            }
        }

        return [
            'pending' => $pendingCovers->count(),
            'downloaded' => $downloaded,
            'failed' => $failed,
            'duration_seconds' => round($startedAt->diffInMilliseconds(now()) / 1000, 2),
        ];
    }

    /**
     * @return Collection<int, array{book: Book, url: string}>
     */
    private function pendingCovers(): Collection
    {
        $coverUrls = $this->upstreamCoverUrls();

        return Book::query()
            ->whereNull('managed_at')
            ->orderBy('id')
            ->get(['id', 'slug', 'cover_image_path'])
            ->toBase()
            ->filter(fn (Book $book): bool => isset($coverUrls[$book->slug]) && ! $this->hasCurrentCover($book, $coverUrls[$book->slug]))
            ->map(fn (Book $book): array => ['book' => $book, 'url' => $coverUrls[$book->slug]])
            ->values();
    }

    /**
     * The current cover URL of every published upstream book, keyed by slug.
     *
     * @return array<string, string>
     */
    private function upstreamCoverUrls(): array
    {
        $coverUrls = [];
        $offset = 0;

        do {
            if ($offset > 0) {
                Sleep::sleep(self::SECONDS_BETWEEN_BATCHES);
            }

            $rows = $this->client->fetchBooks(self::CATALOG_PAGE_SIZE, $offset, RingkasPahamClient::COVER_COLUMNS);

            foreach ($rows as $row) {
                if (filled($row['slug'] ?? null) && filled($row['cover_image_url'] ?? null)) {
                    $coverUrls[(string) $row['slug']] = (string) $row['cover_image_url'];
                }
            }

            $offset += self::CATALOG_PAGE_SIZE;
        } while (count($rows) >= self::CATALOG_PAGE_SIZE);

        return $coverUrls;
    }

    /**
     * Stored file names carry a hash of their source URL, so a changed URL no longer matches.
     */
    private function hasCurrentCover(Book $book, string $sourceUrl): bool
    {
        return $book->cover_image_path !== null
            && str_contains($book->cover_image_path, '-'.$this->sourceUrlHash($sourceUrl).'.');
    }

    private function sourceUrlHash(string $sourceUrl): string
    {
        return substr(sha1($sourceUrl), 0, 10);
    }

    /**
     * Validate a downloaded cover, store it, and replace the previous local file.
     */
    private function storeCover(Book $book, string $sourceUrl, Response|Throwable|null $response): bool
    {
        $extension = $response instanceof Response ? $this->coverExtension($response) : null;

        if ($extension === null) {
            Log::warning('RingkasPaham cover download failed.', [
                'book_id' => $book->id,
                'url' => $sourceUrl,
                'status' => $response instanceof Response ? $response->status() : null,
                'message' => $response instanceof Throwable ? $response->getMessage() : null,
            ]);

            return false;
        }

        $path = sprintf('covers/%s-%s.%s', Str::slug($book->slug), $this->sourceUrlHash($sourceUrl), $extension);
        $disk = Storage::disk(self::DISK);

        if (! $disk->put($path, $response->body())) {
            Log::warning('RingkasPaham cover could not be written.', ['book_id' => $book->id, 'path' => $path]);

            return false;
        }

        $previousPath = $book->cover_image_path;

        $book->update(['cover_image_path' => $path]);

        if ($previousPath !== null && $previousPath !== $path) {
            $disk->delete($previousPath);
        }

        return true;
    }

    /**
     * The file extension for a valid image response, judged from its bytes rather than its headers.
     */
    private function coverExtension(Response $response): ?string
    {
        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();

        if ($body === '' || strlen($body) > self::MAX_COVER_BYTES) {
            return null;
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->buffer($body);

        return self::EXTENSIONS_BY_MIME_TYPE[$mimeType] ?? null;
    }
}
