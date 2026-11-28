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
    /**
     * Save one language of a summary duration and replace its chapters.
     *
     * @param  array{status: string, chapters: list<array{title: string, content: string}>}  $validated
     */
    public function handle(Summary $summary, ContentLocale $locale, array $validated): SummaryTranslation
    {
        $translation = DB::transaction(function () use ($summary, $locale, $validated): SummaryTranslation {
            $status = SummaryStatus::from($validated['status']);
            $translation = $summary->translations()->firstOrNew(['locale' => $locale]);

            $translation->fill([
                'status' => $status,
                'word_count' => $this->countWords($validated['chapters']),
                'published_at' => $status === SummaryStatus::Published ? ($translation->published_at ?? now()) : null,
            ])->save();

            $previousChapters = $translation->chapters()->get();
            $textChanged = SummaryTranslation::hashChapters($previousChapters->all()) !== SummaryTranslation::hashChapters($validated['chapters']);
            $audioStarts = $textChanged ? [] : $previousChapters->pluck('audio_start_seconds', 'position')->all();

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
