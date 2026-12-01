<?php

use App\Models\Book;
use App\Models\ContentPage;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\ReadingProgress;
use App\Models\SavedBook;
use App\Models\SummaryAudio;
use App\Models\User;
use App\Services\CoverColor;
use App\Services\Speech\SummaryAudioStorage;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake(SummaryAudioStorage::DISK);
});

test('the demo catalog is readable in every language', function (string $locale) {
    Process::fake(['*' => Process::result(exitCode: 1)]);

    $this->seed(DemoCatalogSeeder::class);

    $this->getJson(route('api.v1.books.index', ['locale' => $locale]))->assertJsonCount(12, 'data');
    $this->getJson(route('api.v1.books.show', ['book' => 'contoh-taman-pagi', 'locale' => $locale]))
        ->assertOk()
        ->assertJsonCount(3, 'data.summaries');
    $this->getJson(route('api.v1.pages.show', ['slug' => 'privacy', 'locale' => $locale]))->assertOk();
})->with(['id', 'en', 'ms']);

test('demo books get audio when the sample can be created', function () {
    Storage::disk(SummaryAudioStorage::DISK)->put('summary-audio/contoh-sample.mp3', 'audio');

    $this->seed(DemoCatalogSeeder::class);

    expect(SummaryAudio::query()->count())->toBe(36);
    Storage::disk(SummaryAudioStorage::DISK)->assertExists(SummaryAudio::query()->pluck('file_path')->all());
});

test('demo books are seeded without audio when ffmpeg fails', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);

    $this->seed(DemoCatalogSeeder::class);

    expect(Book::query()->count())->toBe(12)->and(SummaryAudio::query()->count())->toBe(0);
});

test('only the demo member can read premium demo books', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);

    $this->seed(DemoCatalogSeeder::class);

    expect(User::query()->where('email', 'member@readora.test')->sole()->hasActiveMembership())->toBeTrue()
        ->and(User::query()->where('email', 'gratis@readora.test')->sole()->hasActiveMembership())->toBeFalse();
});

test('seeding twice adds nothing and leaves other books alone', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);
    $otherBook = Book::factory()->create(['title' => 'Buku lain']);

    $this->seed(DemoCatalogSeeder::class);
    $this->seed(DemoCatalogSeeder::class);

    expect(Book::query()->count())->toBe(13)
        ->and(MembershipPlan::query()->count())->toBe(3)
        ->and(User::query()->count())->toBe(7)
        ->and(Membership::query()->count())->toBe(3)
        ->and(SavedBook::query()->count())->toBe(4)
        ->and(ReadingProgress::query()->count())->toBe(5)
        ->and($otherBook->refresh()->managed_at)->toBeNull();
});

test('every demo account signs in through the API as its situation allows', function (string $email, array $credentials, int $status) {
    Process::fake(['*' => Process::result(exitCode: 1)]);
    $this->seed(DemoCatalogSeeder::class);

    $this->postJson(route('api.v1.auth.login'), ['email' => $email, 'password' => 'password', 'device_name' => 'Test', ...$credentials])
        ->assertStatus($status);
})->with([
    'free' => ['gratis@readora.test', [], 200],
    'unverified' => ['baru@readora.test', [], 200],
    'member' => ['member@readora.test', [], 200],
    'ending soon' => ['bulanan@readora.test', [], 200],
    'expired' => ['kedaluwarsa@readora.test', [], 200],
    'deactivated' => ['nonaktif@readora.test', [], 403],
    'two-factor without a code' => ['dua-langkah@readora.test', [], 422],
    'two-factor with a recovery code' => ['dua-langkah@readora.test', ['recovery_code' => 'contoh-pemulihan-1'], 200],
]);

test('demo accounts have the membership and verification their name promises', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);
    $this->seed(DemoCatalogSeeder::class);
    $account = fn (string $name): User => User::query()->where('email', "{$name}@readora.test")->sole();

    expect($account('bulanan')->hasActiveMembership())->toBeTrue()
        ->and($account('kedaluwarsa')->hasActiveMembership())->toBeFalse()
        ->and($account('baru')->hasVerifiedEmail())->toBeFalse()
        ->and($account('gratis')->hasVerifiedEmail())->toBeTrue()
        ->and($account('member')->interests()->count())->toBeGreaterThan(0);
});

test('the demo member has books to continue, finished books, and a running streak', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);
    $this->seed(DemoCatalogSeeder::class);

    $this->actingAs(User::query()->where('email', 'member@readora.test')->sole(), 'sanctum');
    $this->getJson(route('api.v1.library.continue', ['locale' => 'id']))->assertJsonCount(3, 'data');
    $this->getJson(route('api.v1.library.completed', ['locale' => 'id']))->assertJsonCount(2, 'data');
    $this->getJson(route('api.v1.library.saved', ['locale' => 'id']))->assertJsonCount(4, 'data');
    $this->getJson(route('api.v1.streak'))->assertJsonPath('data.current_days', 4);
});

test('an existing demo account keeps the password and name it was given', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);
    $user = User::factory()->create(['email' => 'gratis@readora.test', 'name' => 'Nama lain', 'password' => 'sandi-sendiri']);

    $this->seed(DemoCatalogSeeder::class);

    expect($user->refresh()->name)->toBe('Nama lain')
        ->and(Hash::check('sandi-sendiri', $user->password))->toBeTrue();
});

test('legal pages an admin already wrote are kept as they are', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);
    $privacy = ContentPage::query()->where('slug', 'privacy')->sole();
    $privacy->translations()->create(['locale' => 'id', 'title' => 'Privasi', 'body' => 'Tulisan admin']);

    $this->seed(DemoCatalogSeeder::class);

    expect($privacy->refresh()->is_published)->toBeFalse()
        ->and($privacy->translations()->pluck('body')->all())->toBe(['Tulisan admin']);
});

test('the demo catalog refuses to run in production', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    expect(fn () => app(DemoCatalogSeeder::class)->setContainer($this->app)->__invoke())->toThrow(RuntimeException::class)
        ->and(Book::query()->count())->toBe(0);
});

test('every demo book has a cover with its own color', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);

    $this->seed(DemoCatalogSeeder::class);

    $paths = Book::query()->pluck('cover_image_path');
    Storage::disk('public')->assertExists($paths->all());
    expect($paths->map(fn (string $path): string => app(CoverColor::class)->of($path))->unique())->toHaveCount(12);
});

test('seeding again replaces only the plain covers of earlier demo books', function () {
    Process::fake(['*' => Process::result(exitCode: 1)]);
    $this->seed(DemoCatalogSeeder::class);
    Storage::disk('public')->put('book-covers/contoh-taman-pagi.png', 'plain');
    $plain = Book::query()->where('slug', 'contoh-taman-pagi')->sole();
    $plain->update(['cover_image_path' => 'book-covers/contoh-taman-pagi.png']);
    $changed = Book::query()->where('slug', 'contoh-kota-lama')->sole();
    $changed->update(['cover_image_path' => 'book-covers/uploaded-by-admin.jpg']);

    $this->seed(DemoCatalogSeeder::class);

    expect($plain->refresh()->cover_image_path)->toBe('book-covers/contoh-taman-pagi.webp')
        ->and($changed->refresh()->cover_image_path)->toBe('book-covers/uploaded-by-admin.jpg');
    Storage::disk('public')->assertMissing('book-covers/contoh-taman-pagi.png');
});
