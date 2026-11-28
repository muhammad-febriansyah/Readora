<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Ai\GenerateSummaryDraftAction;
use App\Actions\Ai\QueueSummaryDraftAction;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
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

    /**
     * Show the summary step for a book.
     */
    public function show(Book $book, SettingRepository $settings): Response
    {
        $book->load(['translations:id,book_id,locale,title', 'summaries:id,book_id,duration_minutes']);
        $titles = $book->translations->mapWithKeys(fn ($translation): array => [$translation->locale->value => $translation->title]);
        $locales = array_map(fn (ContentLocale $locale): array => [
            'value' => $locale->value,
            'label' => $locale->label(),
            'title' => $titles[$locale->value] ?? null,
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
     * Create the chosen durations and, for the AI method, queue a draft per duration and language.
     */
    public function store(Request $request, Book $book, SettingRepository $settings, QueueSummaryDraftAction $queueDraft): RedirectResponse
    {
        $availableLocales = array_map(fn (ContentLocale $locale): string => $locale->value, $this->availableLocales($book, $settings));

        $validated = $request->validate([
            'durations' => ['required', 'array', 'min:1', 'max:6'],
            'durations.*' => ['integer', 'between:1,120', 'distinct'],
            'locales' => ['required', 'array', 'min:1'],
            'locales.*' => ['string', Rule::in($availableLocales), 'distinct'],
            'method' => ['required', Rule::in([self::METHOD_MANUAL, self::METHOD_AI])],
            'notes' => ['nullable', 'string', 'max:20000'],
            'auto_voice' => ['boolean'],
            'chapter_count' => ['nullable', 'integer', 'between:'.GenerateSummaryDraftAction::MIN_CHAPTERS.','.GenerateSummaryDraftAction::MAX_CHAPTERS],
            'style' => ['nullable', Rule::enum(SummaryWritingStyle::class)],
        ], [
            'durations.required' => 'Pilih minimal satu durasi.',
            'locales.required' => 'Pilih minimal satu bahasa.',
            'locales.*.in' => 'Bahasa ini tidak aktif.',
        ], ['durations.*' => 'durasi', 'locales.*' => 'bahasa', 'method' => 'cara membuat', 'notes' => 'catatan', 'chapter_count' => 'jumlah bab', 'style' => 'gaya bahasa']);

        $usesAi = $validated['method'] === self::METHOD_AI;

        if ($usesAi && $settings->openAiApiKey() === null) {
            throw ValidationException::withMessages(['method' => 'Isi OPENAI_API_KEY di file .env untuk membuat ringkasan dengan AI.']);
        }

        $locales = array_map(fn (string $locale): ContentLocale => ContentLocale::from($locale), $validated['locales']);
        $this->ensureBookLanguages($book, $locales);

        $summaries = DB::transaction(fn (): array => collect($validated['durations'])
            ->sort()
            ->map(fn (int $minutes): Summary => $book->summaries()->firstOrCreate(['duration_minutes' => $minutes]))
            ->values()
            ->all());

        if (! $usesAi) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Durasi ditambahkan. Mulai tulis ringkasan pertama.']);

            return to_route('admin.books.summaries.translations.edit', [$book, $summaries[0], $locales[0]]);
        }

        $queued = 0;
        $autoVoice = $request->boolean('auto_voice') && $settings->isVoiceConfigured();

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
                    chapterCount: isset($validated['chapter_count']) ? (int) $validated['chapter_count'] : null,
                    style: isset($validated['style']) ? SummaryWritingStyle::from($validated['style']) : null,
                );
                $queued++;
            }
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $queued === 0
            ? 'Semua ringkasan yang dipilih sudah punya teks atau sedang dibuat.'
            : "AI sedang menulis {$queued} ringkasan. Statusnya terlihat di tabel ringkasan."]);

        return to_route('admin.books.edit', $book);
    }
}
