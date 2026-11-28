<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ai\GenerateSummaryDraftAction;
use App\Actions\Ai\QueueSummaryDraftAction;
use App\Enums\ContentLocale;
use App\Enums\NarrationStyle;
use App\Enums\NarrationVoice;
use App\Enums\SettingGroup;
use App\Enums\SummaryDepth;
use App\Enums\SummaryWritingStyle;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Summary;
use App\Repositories\SettingRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The last step of the book wizard: choose durations and languages, then write the summaries by hand or with AI.
 */
class BookSetupController extends Controller
{
    public const string METHOD_MANUAL = 'manual';

    public const string METHOD_AI = 'ai';

    public const string OUTPUT_TEXT = 'text';

    public const string OUTPUT_TEXT_VOICE = 'text_voice';

    /**
     * Show the summary step for a book.
     */
    public function show(Book $book, SettingRepository $settings): Response
    {
        $book->load(['translations:id,book_id,locale,title,narration_voice,narration_style', 'summaries:id,book_id,duration_minutes']);
        $translations = $book->translations->keyBy(fn (BookTranslation $translation): string => $translation->locale->value);
        $ai = $settings->group(SettingGroup::Ai);
        $locales = array_map(fn (ContentLocale $locale): array => [
            'value' => $locale->value,
            'label' => $locale->label(),
            'title' => $translations->get($locale->value)?->title,
            'voice' => $translations->get($locale->value)?->narration_voice,
            'style' => $translations->get($locale->value)?->narration_style?->value,
            'default_voice' => (string) $ai["voice_{$locale->value}"],
        ], $this->availableLocales($book, $settings));

        return Inertia::render('admin/books/setup', [
            'book' => ['id' => $book->id, 'title' => $book->title, 'cover_url' => $book->cover_url, 'author' => $book->author],
            'locales' => $locales,
            'durationOptions' => $settings->group(SettingGroup::Content)['summary_durations'],
            'existingDurations' => $book->summaries->pluck('duration_minutes')->sort()->values(),
            'wordsPerMinute' => (int) $settings->group(SettingGroup::Content)['words_per_minute'],
            'aiReady' => $settings->openAiApiKey() !== null,
            'voiceReady' => $settings->isVoiceConfigured(),
            'writingStyles' => SummaryWritingStyle::options(),
            'defaultWritingStyle' => $settings->group(SettingGroup::Ai)['writing_style'],
            'chapterLimits' => ['min' => GenerateSummaryDraftAction::MIN_CHAPTERS, 'max' => GenerateSummaryDraftAction::MAX_CHAPTERS, 'min_words' => GenerateSummaryDraftAction::MIN_WORDS_PER_CHAPTER],
            'depths' => SummaryDepth::options(),
            'narrationVoices' => NarrationVoice::options(),
            'narrationStyles' => NarrationStyle::options(),
        ]);
    }

    /**
     * Languages a summary can be made in: the active content languages plus any the book already has, in a fixed order.
     *
     * @return list<ContentLocale>
     */
    private function availableLocales(Book $book, SettingRepository $settings): array
    {
        $active = $settings->group(SettingGroup::Content)['languages'];
        $saved = $book->loadMissing('translations:id,book_id,locale,title')->translations->map(fn (BookTranslation $translation): string => $translation->locale->value)->all();

        return array_values(array_filter(ContentLocale::cases(), fn (ContentLocale $locale): bool => in_array($locale->value, [...$active, ...$saved], true)));
    }

    /**
     * Give the book a language version for each chosen language, using the original title until an editor translates it.
     *
     * @param  list<ContentLocale>  $locales
     */
    private function ensureBookLanguages(Book $book, array $locales): void
    {
        foreach ($locales as $locale) {
            $book->translations()->firstOrCreate(['locale' => $locale], ['title' => $book->title]);
        }
    }

    /**
     * Create the summaries and, for the AI method, queue a draft per summary and language.
     * "Text + voice" summaries are sized by listening minutes; text-only summaries by chapters and depth.
     */
    public function store(Request $request, Book $book, SettingRepository $settings, QueueSummaryDraftAction $queueDraft): RedirectResponse
    {
        $availableLocales = array_map(fn (ContentLocale $locale): string => $locale->value, $this->availableLocales($book, $settings));

        $validated = $request->validate([
            'output' => ['required', Rule::in([self::OUTPUT_TEXT, self::OUTPUT_TEXT_VOICE])],
            'durations' => ['exclude_unless:output,'.self::OUTPUT_TEXT_VOICE, 'required', 'array', 'min:1', 'max:6'],
            'durations.*' => ['integer', 'between:1,120', 'distinct'],
            'depth' => ['exclude_unless:output,'.self::OUTPUT_TEXT, 'required', Rule::enum(SummaryDepth::class)],
            'chapter_count' => ['nullable', 'required_if:output,'.self::OUTPUT_TEXT, 'integer', 'between:'.GenerateSummaryDraftAction::MIN_CHAPTERS.','.GenerateSummaryDraftAction::MAX_CHAPTERS],
            'locales' => ['required', 'array', 'min:1'],
            'locales.*' => ['string', Rule::in($availableLocales), 'distinct'],
            'method' => ['required', Rule::in([self::METHOD_MANUAL, self::METHOD_AI])],
            'notes' => ['nullable', 'string', 'max:20000'],
            'style' => ['nullable', Rule::enum(SummaryWritingStyle::class)],
            'voices' => ['exclude_unless:output,'.self::OUTPUT_TEXT_VOICE, 'nullable', 'array:'.implode(',', $availableLocales)],
            'voices.*.voice' => ['nullable', Rule::enum(NarrationVoice::class)],
            'voices.*.style' => ['nullable', Rule::enum(NarrationStyle::class)],
        ], [
            'durations.required' => 'Pilih minimal satu durasi.',
            'chapter_count.required_if' => 'Pilih jumlah bab.',
            'locales.required' => 'Pilih minimal satu bahasa.',
            'locales.*.in' => 'Bahasa ini tidak aktif.',
            'voices.*.voice' => 'Suara ini tidak tersedia.',
            'voices.*.style' => 'Gaya bicara ini tidak tersedia.',
        ], ['output' => 'jenis ringkasan', 'durations.*' => 'durasi', 'depth' => 'kedalaman', 'locales.*' => 'bahasa', 'method' => 'cara membuat', 'notes' => 'catatan', 'chapter_count' => 'jumlah bab', 'style' => 'gaya bahasa', 'voices.*.voice' => 'suara', 'voices.*.style' => 'gaya bicara']);

        $usesAi = $validated['method'] === self::METHOD_AI;
        $isTextOnly = $validated['output'] === self::OUTPUT_TEXT;

        if ($usesAi && $settings->openAiApiKey() === null) {
            throw ValidationException::withMessages(['method' => 'Isi OPENAI_API_KEY di file .env untuk membuat ringkasan dengan AI.']);
        }

        $locales = array_map(fn (string $locale): ContentLocale => ContentLocale::from($locale), $validated['locales']);
        $this->ensureBookLanguages($book, $locales);

        $chapterCount = isset($validated['chapter_count']) ? (int) $validated['chapter_count'] : null;
        $targetWords = $isTextOnly ? $chapterCount * SummaryDepth::from($validated['depth'])->wordsPerChapter() : null;
        $durations = $isTextOnly
            ? [max(1, (int) round($targetWords / (int) $settings->group(SettingGroup::Content)['words_per_minute']))]
            : $validated['durations'];

        if (! $isTextOnly) {
            $this->saveNarration($book, $locales, $validated['voices'] ?? []);
        }

        $summaries = DB::transaction(fn (): array => collect($durations)
            ->sort()
            ->map(fn (int $minutes): Summary => $book->summaries()->firstOrCreate(['duration_minutes' => $minutes]))
            ->values()
            ->all());

        if (! $usesAi) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Ringkasan disiapkan. Mulai tulis ringkasan pertama.']);

            return to_route('admin.books.summaries.translations.edit', array_filter([$book, $summaries[0], $locales[0], 'chapters' => $isTextOnly ? $chapterCount : null]));
        }

        $queued = 0;
        $firstQueued = null;
        $autoVoice = ! $isTextOnly && $settings->isVoiceConfigured();

        foreach ($summaries as $summary) {
            foreach ($locales as $locale) {
                $hasText = $summary->translations()->where('locale', $locale)->whereHas('chapters')->exists();
                $draft = $summary->drafts()->where('locale', $locale)->first();

                if ($hasText || $draft?->isRunning()) {
                    continue;
                }

                $queueDraft->handle(
                    $summary,
                    $locale,
                    $request->user(),
                    $validated['notes'] ?? null,
                    autoApply: true,
                    autoVoice: $autoVoice,
                    chapterCount: $chapterCount,
                    style: isset($validated['style']) ? SummaryWritingStyle::from($validated['style']) : null,
                    targetWords: $targetWords,
                );
                $firstQueued ??= [$summary, $locale];
                $queued++;
            }
        }

        if ($firstQueued === null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Semua ringkasan yang dipilih sudah punya teks atau sedang dibuat.']);

            return to_route('admin.books.edit', $book);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $queued === 1
            ? 'AI sedang menulis ringkasan ini. Teksnya muncul otomatis begitu selesai.'
            : "AI sedang menulis {$queued} ringkasan. Yang lain bisa dipantau di menu Ringkasan."]);

        return to_route('admin.books.summaries.translations.edit', [$book, $firstQueued[0], $firstQueued[1]]);
    }

    /**
     * Remember the voice and narration style chosen for each language of the book.
     *
     * @param  list<ContentLocale>  $locales
     * @param  array<string, array{voice?: string|null, style?: string|null}>  $voices
     */
    private function saveNarration(Book $book, array $locales, array $voices): void
    {
        foreach ($locales as $locale) {
            $book->translations()->where('locale', $locale)->update([
                'narration_voice' => $voices[$locale->value]['voice'] ?? null,
                'narration_style' => $voices[$locale->value]['style'] ?? null,
            ]);
        }
    }
}
