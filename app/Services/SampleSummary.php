<?php

namespace App\Services;

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use Illuminate\Support\Facades\URL;

/**
 * A free summary the landing page lets visitors try: its key points, first chapter, and audio.
 * Only published summaries of published free books are used, so nothing behind the paywall leaks.
 *
 * @phpstan-type Sample array{
 *     book: array{title: string, author: ?string, cover_url: ?string},
 *     duration_minutes: int,
 *     word_count: int,
 *     key_points: list<string>,
 *     chapter_count: int,
 *     chapter: array{title: string, content: string},
 *     audio: ?array{url: string, duration_seconds: ?int},
 * }
 */
class SampleSummary
{
    /**
     * The summary length shown first when a book has several.
     */
    private const int PREFERRED_MINUTES = 5;

    private const int AUDIO_URL_MINUTES = 60;

    public function __construct(private HtmlSanitizer $sanitizer, private ReadableBooks $readableBooks) {}

    /**
     * @return Sample|null
     */
    public function find(ContentLocale $locale): ?array
    {
        $translation = SummaryTranslation::query()
            ->where('locale', $locale)
            ->where('status', SummaryStatus::Published)
            ->whereHas('summary.book', fn ($query) => $query->where('status', BookStatus::Published)->where('access_level', BookAccessLevel::Free))
            ->whereHas('chapters')
            ->with(['summary.book', 'audio', 'chapters' => fn ($query) => $query->orderBy('position')])
            ->join('summaries', 'summaries.id', '=', 'summary_translations.summary_id')
            ->orderByRaw('abs(summaries.duration_minutes - ?)', [self::PREFERRED_MINUTES])
            ->orderByDesc('summary_translations.published_at')
            ->select('summary_translations.*')
            ->first();

        if ($translation === null) {
            return null;
        }

        $book = $translation->summary->book;
        /** @var SummaryChapter $chapter */
        $chapter = $translation->chapters->first();
        $audio = $translation->audio;

        return [
            'book' => ['title' => $book->title, 'author' => $book->author, 'cover_url' => $book->cover_url],
            'duration_minutes' => $translation->summary->duration_minutes,
            'word_count' => $translation->word_count,
            'key_points' => array_values(array_filter(array_map(
                fn (?string $point): ?string => $this->sanitizer->cleanInline($point),
                $translation->key_points ?? [],
            ))),
            'chapter_count' => $translation->chapters->count(),
            'chapter' => ['title' => $chapter->title, 'content' => $this->sanitizer->clean(HtmlSanitizer::fromPlainText($chapter->content)) ?? ''],
            'audio' => $this->readableBooks->isPlayable($audio) && $audio !== null ? [
                'url' => URL::temporarySignedRoute('api.v1.audio.show', now()->addMinutes(self::AUDIO_URL_MINUTES), ['audio' => $audio->id]),
                'duration_seconds' => $audio->duration_seconds,
            ] : null,
        ];
    }
}
