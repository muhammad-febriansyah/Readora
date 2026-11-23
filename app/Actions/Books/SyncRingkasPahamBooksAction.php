<?php

namespace App\Actions\Books;

use App\Repositories\BookRepository;
use App\Services\RingkasPahamClient;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Throwable;

/**
 * @phpstan-import-type BookRow from BookRepository
 */
class SyncRingkasPahamBooksAction
{
    public const int PAGE_SIZE = 100;

    public const int SECONDS_BETWEEN_REQUESTS = 1;

    public function __construct(
        private RingkasPahamClient $client,
        private BookRepository $books,
    ) {}

    /**
     * Page through the whole RingkasPaham catalog and upsert every book.
     *
     * @param  (Closure(int $rowsInPage): void)|null  $onPage
     * @return array{fetched: int, upserted: int, skipped: int, pages: int, duration_seconds: float}
     */
    public function handle(int $pageSize = self::PAGE_SIZE, ?Closure $onPage = null): array
    {
        $startedAt = now();
        $offset = 0;
        $pages = 0;
        $fetched = 0;
        $upserted = 0;

        do {
            if ($pages > 0) {
                Sleep::sleep(self::SECONDS_BETWEEN_REQUESTS);
            }

            $rows = $this->client->fetchBooks($pageSize, $offset);
            $rowCount = count($rows);

            Log::info('RingkasPaham books page fetched.', [
                'offset' => $offset,
                'rows' => $rowCount,
            ]);

            $books = array_values(array_filter(array_map($this->mapRow(...), $rows)));
            $upserted += $this->books->upsertMany($books);

            $fetched += $rowCount;
            $offset += $pageSize;
            $pages++;

            if ($onPage !== null) {
                $onPage($rowCount);
            }
        } while ($rowCount >= $pageSize);

        $skipped = $fetched - $upserted;

        if ($skipped > 0) {
            Log::warning('RingkasPaham books skipped because required fields were missing.', ['skipped' => $skipped]);
        }

        return [
            'fetched' => $fetched,
            'upserted' => $upserted,
            'skipped' => $skipped,
            'pages' => $pages,
            'duration_seconds' => round($startedAt->diffInMilliseconds(now()) / 1000, 2),
        ];
    }

    /**
     * Map a remote row to local columns, or null when a required field is missing.
     *
     * @param  array<string, mixed>  $row
     * @return BookRow|null
     */
    private function mapRow(array $row): ?array
    {
        foreach (['slug', 'title'] as $requiredField) {
            if (blank($row[$requiredField] ?? null)) {
                return null;
            }
        }

        $categoryName = $this->toNullableString($row['main_category'] ?? null, 255);

        if ($categoryName === null) {
            return null;
        }

        $categoryIds = $this->books->resolveCategoryIds(
            $categoryName,
            $this->toNullableString($row['sub_category'] ?? null, 255),
        );

        $rating = $row['rating'] ?? null;
        $ratingCount = $row['rating_count'] ?? null;

        return [
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'author' => filled($row['author'] ?? null) ? (string) $row['author'] : null,
            ...$categoryIds,
            'rating' => is_numeric($rating) ? round(max(0, min(9.99, (float) $rating)), 2) : null,
            'rating_count' => is_numeric($ratingCount) ? max(0, (int) $ratingCount) : 0,
            'is_featured' => $this->toBoolean($row['is_featured'] ?? null),
            'is_popular' => $this->toBoolean($row['is_popular'] ?? null),
            'tags' => $this->mapTags($row['tags'] ?? null),
            'tier' => filled($row['tier'] ?? null) ? (string) $row['tier'] : null,
            'source_created_at' => $this->toTimestamp($row['created_at'] ?? null),
        ];
    }

    /**
     * Trimmed string, or null when blank or longer than the column allows.
     */
    private function toNullableString(mixed $value, int $maxLength): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' || mb_strlen($value) > $maxLength ? null : $value;
    }

    /**
     * Parse an upstream ISO 8601 timestamp into the application timezone, which is how it is stored.
     */
    private function toTimestamp(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Treat anything other than an explicit truthy value as false.
     */
    private function toBoolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
    }

    /**
     * Normalize remote tags to a list of non-empty strings, or null when none are present.
     *
     * @return list<string>|null
     */
    private function mapTags(mixed $tags): ?array
    {
        if (! is_array($tags)) {
            return null;
        }

        $tags = array_values(array_filter(
            array_map(fn (mixed $tag): string => is_scalar($tag) ? trim((string) $tag) : '', $tags),
            fn (string $tag): bool => $tag !== '',
        ));

        return $tags === [] ? null : $tags;
    }
}
