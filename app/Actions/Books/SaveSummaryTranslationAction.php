<?php

namespace App\Actions\Books;

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SummaryStatus;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Services\HtmlSanitizer;
use Illuminate\Support\Facades\DB;

class SaveSummaryTranslationAction
{
    public function __construct(private HtmlSanitizer $sanitizer) {}

    /**
     * Save one language of a summary duration and replace its chapters.
     *
     * Key points and the reflection are only changed when they are given.
     *
     * @param  array{status: string, chapters: list<array{title: string, content: string}>, key_points?: list<string|null>|null, reflection?: string|null}  $validated
     */
    public function handle(Summary $summary, ContentLocale $locale, array $validated): SummaryTranslation
    {
        $translation = DB::transaction(function () use ($summary, $locale, $validated): SummaryTranslation {
            $status = SummaryStatus::from($validated['status']);
            $translation = $summary->translations()->firstOrNew(['locale' => $locale]);
            $previousReflection = $translation->reflection;

            $translation->fill([
                'status' => $status,
                'word_count' => $this->countWords($validated['chapters']),
                'published_at' => $status === SummaryStatus::Published ? ($translation->published_at ?? now()) : null,
            ]);

            if (array_key_exists('key_points', $validated)) {
                $keyPoints = array_values(array_filter(array_map(fn (?string $point): ?string => $this->sanitizer->cleanInline($point), $validated['key_points'] ?? [])));
                $translation->key_points = $keyPoints === [] ? null : $keyPoints;
            }

            if (array_key_exists('reflection', $validated)) {
                $translation->reflection = $this->sanitizer->clean(HtmlSanitizer::fromPlainText($validated['reflection']));
            }

            $translation->save();

            $previousChapters = $translation->chapters()->get();
            $chaptersChanged = SummaryTranslation::hashChapters($previousChapters->all()) !== SummaryTranslation::hashChapters($validated['chapters']);
            $textChanged = SummaryTranslation::hashChapters($previousChapters->all(), $previousReflection) !== SummaryTranslation::hashChapters($validated['chapters'], $translation->reflection);
            $audioStarts = $chaptersChanged ? [] : $previousChapters->pluck('audio_start_seconds', 'position')->all();

            $translation->chapters()->delete();
            $translation->chapters()->createMany(array_map(
                fn (array $chapter, int $index): array => [
                    'position' => $index + 1,
                    'title' => trim($chapter['title']),
                    'content' => trim($chapter['content']),
                    'audio_start_seconds' => $audioStarts[$index + 1] ?? null,
                ],
                $validated['chapters'],
                array_keys($validated['chapters']),
            ));

            if ($textChanged) {
                $translation->audio()->where('status', AudioStatus::Ready)->update(['status' => AudioStatus::Stale]);
                $translation->update(['reflection_audio_start_seconds' => null]);
            }

            return $translation;
        });

        $summary->book->unpublishIfEmpty();

        return $translation;
    }

    /**
     * @param  list<array{title: string, content: string}>  $chapters
     */
    private function countWords(array $chapters): int
    {
        $text = trim(implode(' ', array_map(HtmlSanitizer::toPlainText(...), array_column($chapters, 'content'))));

        return $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []);
    }
}
