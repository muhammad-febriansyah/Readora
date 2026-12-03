<?php

namespace Database\Seeders;

use App\Actions\Books\SaveSummaryTranslationAction;
use App\Enums\AudioStatus;
use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Enums\CouponType;
use App\Enums\FaqCategory;
use App\Enums\MembershipStatus;
use App\Enums\SummaryStatus;
use App\Models\Announcement;
use App\Models\Author;
use App\Models\Banner;
use App\Models\Book;
use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\SavedBook;
use App\Models\SummaryTranslation;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\Speech\SummaryAudioStorage;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Fictional content for building the mobile app locally. Every book slug starts with "contoh-",
 * crawled books are never touched, and running it again only adds what is missing.
 */
class DemoCatalogSeeder extends Seeder
{
    private const string SAMPLE_AUDIO_PATH = 'summary-audio/contoh-sample.mp3';

    private const int SAMPLE_AUDIO_SECONDS = 60;

    private const int AUDIO_DURATION_MINUTES = 5;

    /**
     * Enter this key by hand in an authenticator app to sign in as dua-langkah@readora.test.
     */
    private const string TWO_FACTOR_SECRET = 'JBSWY3DPEHPK3PXP';

    /**
     * Each one works once.
     *
     * @var list<string>
     */
    private const array RECOVERY_CODES = ['contoh-pemulihan-1', 'contoh-pemulihan-2', 'contoh-pemulihan-3'];

    /**
     * Seed the fictional catalog.
     */
    public function run(SaveSummaryTranslationAction $saveTranslation): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoCatalogSeeder must not run in production.');
        }

        $this->seedPlans();
        $this->seedUsers();
        $this->seedMarketing();
        $this->seedPages();

        $hasSampleAudio = $this->createSampleAudio();

        foreach ($this->books() as $index => $data) {
            $existing = Book::query()->where('slug', $data['slug'])->first();

            if ($existing !== null) {
                $this->refreshCover($existing);

                continue;
            }

            DB::transaction(fn () => $this->seedBook($data, $index, $saveTranslation, $hasSampleAudio));
        }

        $this->seedMemberActivity();
    }

    private function seedPlans(): void
    {
        $plans = [
            ['slug' => 'contoh-bulanan', 'name' => 'Contoh Bulanan', 'price' => 49000, 'compare_at_price' => null, 'seats' => 1, 'duration_days' => 30],
            ['slug' => 'contoh-tahunan', 'name' => 'Contoh Tahunan', 'price' => 399000, 'compare_at_price' => 588000, 'seats' => 1, 'duration_days' => 365],
            ['slug' => 'contoh-keluarga', 'name' => 'Contoh Keluarga', 'price' => 899000, 'compare_at_price' => null, 'seats' => 4, 'duration_days' => null],
        ];

        foreach ($plans as $index => $plan) {
            MembershipPlan::query()->firstOrCreate(['slug' => $plan['slug']], [
                ...$plan,
                'description' => 'Paket contoh untuk pengembangan aplikasi.',
                'is_active' => true,
                'sort_order' => 100 + $index,
            ]);
        }

        Coupon::query()->firstOrCreate(['code' => 'CONTOH10'], ['type' => CouponType::Percent, 'value' => 10, 'is_active' => true]);
        Coupon::query()->firstOrCreate(['code' => 'CONTOH100'], ['type' => CouponType::Percent, 'value' => 100, 'is_active' => true]);
    }

    /**
     * One account for each situation the app has to handle. An account that already exists keeps its data.
     */
    private function seedUsers(): void
    {
        $this->createUser('gratis@readora.test', 'Pembaca Gratis');
        $this->createUser('baru@readora.test', 'Pembaca Baru', ['email_verified_at' => null]);
        $this->createUser('nonaktif@readora.test', 'Pembaca Nonaktif', ['deactivated_at' => now()]);
        $this->createUser('dua-langkah@readora.test', 'Pembaca Dua Langkah', [
            'two_factor_secret' => encrypt(self::TWO_FACTOR_SECRET),
            'two_factor_recovery_codes' => encrypt(json_encode(self::RECOVERY_CODES, JSON_THROW_ON_ERROR)),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->createMembership($this->createUser('member@readora.test', 'Pembaca Member'), 'contoh-keluarga', now(), null);
        $this->createMembership($this->createUser('bulanan@readora.test', 'Pembaca Bulanan'), 'contoh-bulanan', now()->subDays(25), now()->addDays(5));
        $this->createMembership($this->createUser('kedaluwarsa@readora.test', 'Pembaca Kedaluwarsa'), 'contoh-bulanan', now()->subDays(60), now()->subDays(30));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $email, string $name, array $attributes = []): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->forceFill(['name' => $name, 'password' => 'password', 'email_verified_at' => now(), ...$attributes])->save();
        }

        return $user;
    }

    private function createMembership(User $user, string $planSlug, CarbonInterface $startsAt, ?CarbonInterface $endsAt): void
    {
        Membership::query()->firstOrCreate([
            'user_id' => $user->id,
            'membership_plan_id' => MembershipPlan::query()->where('slug', $planSlug)->firstOrFail()->id,
        ], ['status' => MembershipStatus::Active, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'note' => 'Data contoh']);
    }

    /**
     * Interests, saved books, unfinished and finished summaries, and a streak for the member account.
     */
    private function seedMemberActivity(): void
    {
        $member = User::query()->where('email', 'member@readora.test')->firstOrFail();

        if (SavedBook::query()->where('user_id', $member->id)->exists() || ReadingProgress::query()->where('user_id', $member->id)->exists()) {
            return;
        }

        $books = Book::query()->where('slug', 'like', 'contoh-%')->orderBy('id')->limit(5)->get();

        if (! $member->interests()->exists()) {
            $member->interests()->attach($books->pluck('category_id')->unique()->values());
        }

        foreach ($books->take(4) as $book) {
            SavedBook::query()->create(['user_id' => $member->id, 'book_id' => $book->id]);
        }

        foreach ($books as $index => $book) {
            $translation = SummaryTranslation::query()
                ->where('locale', ContentLocale::Indonesian)
                ->whereHas('summary', fn ($query) => $query->whereBelongsTo($book)->where('duration_minutes', self::AUDIO_DURATION_MINUTES))
                ->first();

            if ($translation === null) {
                continue;
            }

            $isFinished = $index >= 3;

            ReadingProgress::query()->create([
                'user_id' => $member->id,
                'summary_translation_id' => $translation->id,
                'summary_chapter_id' => $translation->chapters()->skip($isFinished ? 3 : $index)->value('id'),
                'last_audio_second' => $isFinished ? 0 : 10 * ($index + 1),
                'progress_percent' => $isFinished ? 100 : 25 * ($index + 1),
                'completed_at' => $isFinished ? now()->subDays($index) : null,
                'last_read_at' => now()->subHours($index + 1),
            ]);
        }

        ReadingStreak::query()->firstOrCreate(['user_id' => $member->id], [
            'current_days' => 4,
            'longest_days' => 12,
            'last_activity_on' => now(config('readora.default_timezone'))->subDay()->toDateString(),
        ]);
    }

    private function seedMarketing(): void
    {
        foreach (Banner::PLACEMENTS as $index => $placement) {
            Banner::query()->firstOrCreate(['link_url' => "https://readora.test/contoh/{$placement}"], [
                'placement' => $placement,
                'title' => ['id' => 'Banner contoh', 'en' => 'Sample banner', 'ms' => 'Sepanduk contoh'],
                'body' => ['id' => 'Hanya untuk pengembangan.', 'en' => 'For development only.', 'ms' => 'Untuk pembangunan sahaja.'],
                'is_active' => true,
                'sort_order' => 100 + $index,
            ]);
        }

        foreach (FaqCategory::cases() as $index => $category) {
            Faq::query()->firstOrCreate(['category' => $category, 'sort_order' => 100 + $index], [
                'question' => ['id' => 'Pertanyaan contoh?', 'en' => 'Sample question?', 'ms' => 'Soalan contoh?'],
                'answer' => ['id' => 'Jawaban contoh.', 'en' => 'Sample answer.', 'ms' => 'Jawapan contoh.'],
                'is_active' => true,
            ]);
        }

        Testimonial::query()->firstOrCreate(['name' => 'Pembaca Contoh'], [
            'role' => ['id' => 'Tokoh fiktif', 'en' => 'Fictional reader', 'ms' => 'Pembaca fiksyen'],
            'quote' => ['id' => 'Testimoni contoh.', 'en' => 'Sample testimonial.', 'ms' => 'Testimoni contoh.'],
            'rating' => 5,
            'is_active' => true,
            'sort_order' => 100,
        ]);

        Announcement::query()->firstOrCreate(['link_url' => 'https://readora.test/contoh/pengumuman'], [
            'title' => ['id' => 'Pengumuman contoh', 'en' => 'Sample announcement', 'ms' => 'Pengumuman contoh'],
            'body' => ['id' => 'Isi pengumuman contoh.', 'en' => 'Sample announcement body.', 'ms' => 'Isi pengumuman contoh.'],
            'published_at' => now(),
        ]);
    }

    /**
     * Placeholder legal pages and one blog post. Pages an admin already wrote are kept.
     */
    private function seedPages(): void
    {
        $pages = [
            ...array_map(fn (string $slug): array => [ContentPageType::Page, $slug], ContentPage::REQUIRED_SLUGS),
            [ContentPageType::Blog, 'contoh-artikel'],
        ];

        foreach ($pages as [$type, $slug]) {
            $page = ContentPage::query()->firstOrCreate(['type' => $type, 'slug' => $slug]);

            if ($page->translations()->exists()) {
                continue;
            }

            $page->update(['is_published' => true, 'published_at' => now()]);

            foreach (ContentLocale::cases() as $locale) {
                $page->translations()->create([
                    'locale' => $locale,
                    'title' => "Contoh: {$slug}",
                    'excerpt' => 'Teks contoh.',
                    'body' => '<p>Teks contoh untuk pengembangan. Bukan dokumen resmi.</p>',
                ]);
            }
        }
    }

    /**
     * @param  array{slug: string, category: string, author: string, access: BookAccessLevel, titles: array<string, string>}  $data
     */
    private function seedBook(array $data, int $index, SaveSummaryTranslationAction $saveTranslation, bool $hasSampleAudio): void
    {
        $category = Category::query()->firstOrCreate(['name' => $data['category']]);
        $author = Author::query()->firstOrCreate(['slug' => Author::slugFor($data['author'])], ['name' => $data['author']]);

        $book = new Book([
            'slug' => $data['slug'],
            'title' => $data['titles']['id'],
            'author' => $data['author'],
            'category_id' => $category->id,
            'cover_image_path' => $this->createCover($data['slug']),
            'rating' => 4.5,
            'rating_count' => 150 - $index * 10,
            'is_featured' => $index < 2,
            'is_popular' => $index % 2 === 0,
            'tags' => ['contoh'],
            'tier' => 'mainstream',
            'status' => BookStatus::Published,
            'access_level' => $data['access'],
        ]);
        $book->forceFill(['managed_at' => now()])->save();
        $book->authors()->attach($author, ['position' => 0]);

        foreach (ContentLocale::cases() as $locale) {
            $author->translations()->firstOrCreate(['locale' => $locale], ['bio' => $this->text($locale)['bio']]);
            $book->translations()->create([
                'locale' => $locale,
                'title' => $data['titles'][$locale->value],
                'overview' => $this->text($locale)['overview'],
                'learning_points' => $this->text($locale)['points'],
                'target_readers' => $this->text($locale)['readers'],
                'tags' => ['contoh'],
            ]);
        }

        foreach ([3, self::AUDIO_DURATION_MINUTES, 10] as $minutes) {
            $summary = $book->summaries()->create(['duration_minutes' => $minutes])->setRelation('book', $book);

            foreach (ContentLocale::cases() as $locale) {
                $text = $this->text($locale);
                $translation = $saveTranslation->handle($summary, $locale, [
                    'status' => SummaryStatus::Published->value,
                    'chapters' => array_map(fn (string $title): array => [
                        'title' => $title,
                        'content' => str_repeat("<p>{$text['paragraph']}</p>", $minutes),
                    ], $text['chapters']),
                    'key_points' => $text['points'],
                    'reflection' => $text['reflection'],
                ]);

                if ($hasSampleAudio && $minutes === self::AUDIO_DURATION_MINUTES) {
                    $this->attachAudio($translation);
                }
            }
        }
    }

    /**
     * Give a translation its own copy of the sample audio, with chapters spread evenly over it.
     */
    private function attachAudio(SummaryTranslation $translation): void
    {
        $disk = Storage::disk(SummaryAudioStorage::DISK);
        $path = "summary-audio/contoh-{$translation->id}.mp3";
        $chapters = $translation->chapters()->get();
        $secondsPerPart = intdiv(self::SAMPLE_AUDIO_SECONDS, $chapters->count() + 1);

        $disk->copy(self::SAMPLE_AUDIO_PATH, $path);

        $translation->audio()->create([
            'status' => AudioStatus::Ready,
            'content_hash' => SummaryTranslation::hashChapters($chapters->all(), $translation->reflection),
            'file_path' => $path,
            'duration_seconds' => self::SAMPLE_AUDIO_SECONDS,
            'file_size' => $disk->size($path),
            'voice_name' => 'contoh',
            'model' => 'contoh',
        ]);

        foreach ($chapters as $chapter) {
            $chapter->update(['audio_start_seconds' => ($chapter->position - 1) * $secondsPerPart]);
        }

        $translation->update(['reflection_audio_start_seconds' => $chapters->count() * $secondsPerPart]);
    }

    /**
     * Create a quiet tone with ffmpeg. Without ffmpeg the books are seeded without audio.
     */
    private function createSampleAudio(): bool
    {
        $disk = Storage::disk(SummaryAudioStorage::DISK);

        if ($disk->exists(self::SAMPLE_AUDIO_PATH)) {
            return true;
        }

        $disk->makeDirectory(dirname(self::SAMPLE_AUDIO_PATH));

        $isCreated = Process::run([
            (string) config('services.ffmpeg.path'), '-y', '-f', 'lavfi', '-i', 'sine=frequency=330:duration='.self::SAMPLE_AUDIO_SECONDS,
            '-filter:a', 'volume=0.2', '-b:a', '64k', $disk->path(self::SAMPLE_AUDIO_PATH),
        ])->successful();

        if (! $isCreated) {
            $this->command?->warn('ffmpeg is not available, so the sample books have no audio.');
        }

        return $isCreated;
    }

    private function createCover(string $slug): string
    {
        $path = "book-covers/{$slug}.webp";
        Storage::disk('public')->put($path, (string) file_get_contents(database_path("seeders/covers/{$slug}.webp")));

        return $path;
    }

    /**
     * Demo books from before the drawn covers existed still have a plain one.
     */
    private function refreshCover(Book $book): void
    {
        $plainCover = "book-covers/{$book->slug}.png";

        if ($book->cover_image_path !== $plainCover) {
            return;
        }

        $book->update(['cover_image_path' => $this->createCover($book->slug)]);
        Storage::disk('public')->delete($plainCover);
    }

    /**
     * @return list<array{slug: string, category: string, author: string, access: BookAccessLevel, titles: array<string, string>}>
     */
    private function books(): array
    {
        return [
            ['slug' => 'contoh-taman-pagi', 'category' => 'Contoh Kebiasaan', 'author' => 'Raka Contoh', 'access' => BookAccessLevel::Free, 'titles' => ['id' => 'Taman Pagi', 'en' => 'The Morning Garden', 'ms' => 'Taman Pagi Hari']],
            ['slug' => 'contoh-peta-kecil', 'category' => 'Contoh Kebiasaan', 'author' => 'Raka Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Peta Kecil', 'en' => 'The Small Map', 'ms' => 'Peta Kecil Kita']],
            ['slug' => 'contoh-warung-sabar', 'category' => 'Contoh Bisnis', 'author' => 'Sinta Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Warung Sabar', 'en' => 'The Patient Shop', 'ms' => 'Kedai Sabar']],
            ['slug' => 'contoh-laci-uang', 'category' => 'Contoh Bisnis', 'author' => 'Sinta Contoh', 'access' => BookAccessLevel::Free, 'titles' => ['id' => 'Laci Uang', 'en' => 'The Money Drawer', 'ms' => 'Laci Wang']],
            ['slug' => 'contoh-ruang-hening', 'category' => 'Contoh Psikologi', 'author' => 'Damar Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Ruang Hening', 'en' => 'The Quiet Room', 'ms' => 'Ruang Sunyi']],
            ['slug' => 'contoh-jembatan-kata', 'category' => 'Contoh Psikologi', 'author' => 'Damar Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Jembatan Kata', 'en' => 'The Bridge of Words', 'ms' => 'Jambatan Kata']],
            ['slug' => 'contoh-celengan-tenang', 'category' => 'Contoh Keuangan', 'author' => 'Sinta Contoh', 'access' => BookAccessLevel::Free, 'titles' => ['id' => 'Celengan Tenang', 'en' => 'The Calm Piggy Bank', 'ms' => 'Tabung Tenang']],
            ['slug' => 'contoh-napas-panjang', 'category' => 'Contoh Kesehatan', 'author' => 'Damar Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Napas Panjang', 'en' => 'A Long Breath', 'ms' => 'Nafas Panjang']],
            ['slug' => 'contoh-kota-lama', 'category' => 'Contoh Sejarah', 'author' => 'Laras Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Kota Lama', 'en' => 'The Old Town', 'ms' => 'Kota Lama Kita']],
            ['slug' => 'contoh-mesin-kecil', 'category' => 'Contoh Teknologi', 'author' => 'Raka Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Mesin Kecil', 'en' => 'The Little Machine', 'ms' => 'Mesin Kecil Kita']],
            ['slug' => 'contoh-meja-makan', 'category' => 'Contoh Keluarga', 'author' => 'Laras Contoh', 'access' => BookAccessLevel::Free, 'titles' => ['id' => 'Meja Makan', 'en' => 'The Dinner Table', 'ms' => 'Meja Makan Kita']],
            ['slug' => 'contoh-kertas-kosong', 'category' => 'Contoh Kreativitas', 'author' => 'Damar Contoh', 'access' => BookAccessLevel::Premium, 'titles' => ['id' => 'Kertas Kosong', 'en' => 'The Blank Page', 'ms' => 'Kertas Kosong Kita']],
        ];
    }

    /**
     * @return array{bio: string, overview: string, points: list<string>, readers: list<string>, chapters: list<string>, paragraph: string, reflection: string}
     */
    private function text(ContentLocale $locale): array
    {
        return match ($locale) {
            ContentLocale::Indonesian => [
                'bio' => 'Penulis fiktif untuk data contoh.',
                'overview' => 'Buku fiktif untuk menguji tampilan aplikasi.',
                'points' => ['Mulai dari langkah kecil.', 'Ulangi sampai terasa mudah.', 'Periksa hasilnya setiap minggu.'],
                'readers' => ['Ingin lebih konsisten', 'Sering menunda'],
                'chapters' => ['Mulai kecil', 'Jaga ritme', 'Lihat hasil', 'Lanjutkan'],
                'paragraph' => 'Ini <strong>teks contoh</strong> yang cukup panjang untuk menguji ukuran huruf, jarak baris, dan sorotan. Setiap langkah kecil memberi petunjuk tentang langkah berikutnya.',
                'reflection' => 'Langkah kecil apa yang akan kamu mulai hari ini?',
            ],
            ContentLocale::English => [
                'bio' => 'A fictional author for sample data.',
                'overview' => 'A fictional book for testing the app screens.',
                'points' => ['Start with a small step.', 'Repeat it until it feels easy.', 'Review the result every week.'],
                'readers' => ['Want to be consistent', 'Often put things off'],
                'chapters' => ['Start small', 'Keep the rhythm', 'See the result', 'Carry on'],
                'paragraph' => 'This is <strong>sample text</strong>, long enough to test font size, line spacing, and highlights. Every small step gives a hint about the next one.',
                'reflection' => 'Which small step will you start today?',
            ],
            ContentLocale::Malay => [
                'bio' => 'Penulis fiksyen untuk data contoh.',
                'overview' => 'Buku fiksyen untuk menguji paparan aplikasi.',
                'points' => ['Mulakan dengan langkah kecil.', 'Ulang sehingga terasa mudah.', 'Semak hasilnya setiap minggu.'],
                'readers' => ['Mahu lebih konsisten', 'Sering bertangguh'],
                'chapters' => ['Mulakan kecil', 'Jaga rentak', 'Lihat hasil', 'Teruskan'],
                'paragraph' => 'Ini <strong>teks contoh</strong> yang cukup panjang untuk menguji saiz huruf, jarak baris dan sorotan. Setiap langkah kecil memberi petunjuk tentang langkah seterusnya.',
                'reflection' => 'Langkah kecil apakah yang akan anda mulakan hari ini?',
            ],
        };
    }
}
