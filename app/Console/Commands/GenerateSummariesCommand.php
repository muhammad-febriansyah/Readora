<?php

namespace App\Console\Commands;

use App\Actions\Ai\ProfileBookAction;
use App\Actions\Ai\QueueSummaryDraftAction;
use App\Enums\ContentLocale;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\SummaryTheme;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Signature('readora:generate-summaries
    {list : A text file with one book slug per line; lines starting with # are skipped}
    {--minutes=15 : Length of the summary in listening minutes}
    {--locales=id,en,ms : Languages to write, separated by commas}
    {--only= : Only these slugs from the list, separated by commas, for a pilot run}
    {--check : Only ask the AI how well it knows each book, without writing anything}
    {--include-low : Also write books the AI says it barely knows}
    {--admin= : Email of the admin the drafts are requested by; the first admin when empty}')]
#[Description('Queue AI summaries with narration for a list of books. The writing and narration style follow each book\'s category; the voice is the default voice of each language. Drafts are applied but stay unpublished until an editor publishes them.')]
class GenerateSummariesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SettingRepository $settings, ProfileBookAction $profileBook, QueueSummaryDraftAction $queueDraft): int
    {
        $books = $this->books();
        $locales = array_values(array_filter(array_map(fn (string $locale): ?ContentLocale => ContentLocale::tryFrom(trim($locale)), explode(',', (string) $this->option('locales')))));
        $minutes = (int) $this->option('minutes');
        $admin = $this->admin();

        if ($books === null || $locales === [] || $minutes < 1 || $admin === null) {
            return self::FAILURE;
        }

        if ($settings->openAiApiKey() === null) {
            $this->components->error('Isi OPENAI_API_KEY di file .env dulu.');

            return self::FAILURE;
        }

        $rows = [];
        $queued = 0;

        foreach ($books as $book) {
            $theme = SummaryTheme::forCategory($book->category->name);
            $knowledge = $profileBook->handle($book)['knowledge'] ?? null;
            $status = match (true) {
                $knowledge === null => 'dilewati: profil buku gagal dibuat',
                $this->option('check') => 'dicek',
                $knowledge === 'low' && ! $this->option('include-low') => 'dilewati: AI kurang kenal',
                default => $this->queueBook($book, $theme, $locales, $minutes, $admin, $settings, $queueDraft, $queued),
            };

            $rows[] = [$book->slug, $book->category->name, $theme->name, $knowledge ?? '-', $status];
        }

        $this->table(['Buku', 'Kategori', 'Tema', 'Pengetahuan AI', 'Status'], $rows);
        $this->components->info($this->option('check')
            ? 'Tidak ada yang ditulis. Jalankan tanpa --check untuk mengantrekan ringkasan.'
            : "{$queued} ringkasan masuk antrean. Pantau di admin, menu Ringkasan.");

        return self::SUCCESS;
    }

    /**
     * Give the book every language with the theme's narration style, then queue one draft per language.
     *
     * @param  list<ContentLocale>  $locales
     */
    private function queueBook(Book $book, SummaryTheme $theme, array $locales, int $minutes, User $admin, SettingRepository $settings, QueueSummaryDraftAction $queueDraft, int &$queued): string
    {
        $summary = DB::transaction(function () use ($book, $theme, $locales, $minutes) {
            foreach ($locales as $locale) {
                $translation = $book->translations()->firstOrCreate(['locale' => $locale], ['title' => $book->title]);
                $translation->update(['narration_style' => $theme->narrationStyle]);
            }

            return $book->summaries()->firstOrCreate(['duration_minutes' => $minutes]);
        });

        $count = 0;

        foreach ($locales as $locale) {
            $hasText = $summary->translations()->where('locale', $locale)->whereHas('chapters')->exists();

            if ($hasText) {
                continue;
            }

            try {
                $queueDraft->handle($summary, $locale, $admin, autoApply: true, autoVoice: $settings->isVoiceConfigured(), style: $theme->writingStyle);
                $count++;
            } catch (ValidationException) {
                continue;
            }
        }

        $queued += $count;

        return $count === 0 ? 'sudah ada atau sedang ditulis' : "{$count} bahasa diantrekan";
    }

    /**
     * The books of the list file in its order, limited by --only. Null when nothing can be read.
     *
     * @return list<Book>|null
     */
    private function books(): ?array
    {
        $path = (string) $this->argument('list');
        $path = is_file($path) ? $path : base_path($path);

        if (! is_file($path)) {
            $this->components->error("Daftar buku tidak ditemukan: {$path}");

            return null;
        }

        $slugs = array_values(array_filter(
            array_map('trim', explode("\n", (string) file_get_contents($path))),
            fn (string $line): bool => $line !== '' && ! str_starts_with($line, '#'),
        ));

        if (filled($this->option('only'))) {
            $only = array_map('trim', explode(',', (string) $this->option('only')));
            $slugs = array_values(array_intersect($slugs, $only));
        }

        $found = Book::query()->whereIn('slug', $slugs)->with('category:id,name')->get()->keyBy('slug');

        foreach (array_diff($slugs, $found->keys()->all()) as $missing) {
            $this->components->warn("Buku tidak ada di katalog: {$missing}");
        }

        return array_values(array_filter(array_map(fn (string $slug): ?Book => $found->get($slug), $slugs)));
    }

    private function admin(): ?User
    {
        $admin = User::query()
            ->where('role', UserRole::Admin)
            ->when($this->option('admin'), fn ($query, string $email) => $query->where('email', $email))
            ->orderBy('id')
            ->first();

        if ($admin === null) {
            $this->components->error('Admin tidak ditemukan. Pakai --admin=email dari akun admin.');
        }

        return $admin;
    }
}
