<?php

namespace App\Http\Controllers;

use App\Enums\SettingGroup;
use App\Models\AuthorTranslation;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Repositories\SettingRepository;
use App\Services\RingkasPahamClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class BookContentController extends Controller
{
    public function __invoke(string $slug, RingkasPahamClient $client, SettingRepository $settings): JsonResponse
    {
        abort_unless(config('services.ringkaspaham.enabled'), 404);

        $book = Book::query()->where('slug', $slug)->firstOrFail(['id', 'slug', 'managed_at']);

        if ($book->managed_at !== null) {
            return response()->json($this->localContent($book, $settings));
        }

        $cacheKey = "book-content:v2:{$book->slug}";
        $payload = Cache::get($cacheKey);

        if ($payload === null) {
            try {
                $raw = $client->fetchBookContent($book->slug);
            } catch (RequestException|ConnectionException|RuntimeException) {
                return response()->json(['message' => 'Ringkasan belum bisa dimuat.'], 502);
            }

            $payload = [
                'overview' => $raw['book_overview'] ?? null,
                'youll_learn' => array_values(array_filter(
                    (array) ($raw['youll_learn'] ?? []),
                    static fn (mixed $value): bool => is_string($value) && $value !== '',
                )),
                'author_bio' => $raw['author_bio'] ?? null,
            ];

            Cache::put($cacheKey, $payload, now()->addHours(24));
        }

        return response()->json($payload);
    }

    /**
     * @return array{overview: ?string, youll_learn: list<string>, author_bio: ?string}
     */
    private function localContent(Book $book, SettingRepository $settings): array
    {
        $defaultLocale = $settings->group(SettingGroup::Content)['default_locale'];

        /** @var BookTranslation|null $translation */
        $translation = $book->translations()
            ->orderByRaw('case when locale = ? then 0 else 1 end', [$defaultLocale])
            ->first();

        return [
            'overview' => $translation?->overview,
            'youll_learn' => $translation?->learning_points ?? [],
            'author_bio' => AuthorTranslation::query()
                ->whereIn('author_id', $book->authors()->select('authors.id'))
                ->whereNotNull('bio')
                ->orderByRaw('case when locale = ? then 0 else 1 end', [$defaultLocale])
                ->value('bio'),
        ];
    }
}
