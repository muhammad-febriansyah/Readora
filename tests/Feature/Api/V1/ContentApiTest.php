<?php

use App\Enums\AudioStatus;
use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Category;
use App\Models\Membership;
use App\Models\SubCategory;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\SettingRepository;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * @return array{0: Book, 1: Summary, 2: SummaryTranslation}
 */
function publishedBook(BookAccessLevel $access = BookAccessLevel::Premium, ContentLocale $locale = ContentLocale::Indonesian, int $chapters = 3): array
{
    $book = Book::factory()->create(['status' => BookStatus::Published, 'access_level' => $access]);
    $book->authors()->attach(Author::factory()->create(), ['position' => 0]);
    BookTranslation::factory()->for($book)->create(['locale' => $locale, 'title' => "Judul {$locale->value}"]);
    $summary = Summary::factory()->for($book)->create(['duration_minutes' => 5]);
    $translation = SummaryTranslation::factory()->published()->for($summary)->create(['locale' => $locale]);

    foreach (range(1, $chapters) as $position) {
        SummaryChapter::factory()->for($translation, 'translation')->create(['position' => $position, 'title' => "Bab {$position}"]);
    }

    return [$book, $summary, $translation];
}

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

test('the catalog only lists published books readable in the language', function () {
    [$book] = publishedBook();
    publishedBook(locale: ContentLocale::English);
    Book::factory()->create(['status' => BookStatus::Draft]);

    $this->getJson(route('api.v1.books.index', ['locale' => 'id']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', $book->slug)
        ->assertJsonPath('data.0.title', 'Judul id')
        ->assertJsonPath('locale', 'id');
});

test('the language can come from the accept language header', function () {
    publishedBook(locale: ContentLocale::English);

    $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
        ->getJson(route('api.v1.books.index'))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('locale', 'en');
});

test('the catalog can be filtered by category and search', function () {
    [$book] = publishedBook();
    publishedBook();
    $category = Category::factory()->create();
    $book->update(['category_id' => $category->id, 'title' => 'Kebiasaan Kecil']);

    $this->getJson(route('api.v1.books.index', ['category' => $category->id]))->assertJsonCount(1, 'data');
    $this->getJson(route('api.v1.books.index', ['search' => 'kebiasaan']))->assertJsonCount(1, 'data');
});

test('the catalog query count does not grow with more books', function () {
    publishedBook();
    $this->getJson(route('api.v1.books.index'))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->getJson(route('api.v1.books.index'))->assertOk();
    $baseline = count(DB::getQueryLog());

    foreach (range(1, 4) as $unused) {
        publishedBook();
    }

    DB::flushQueryLog();
    $this->getJson(route('api.v1.books.index'))->assertJsonCount(5, 'data');

    expect(count(DB::getQueryLog()))->toBe($baseline);
    DB::disableQueryLog();
});

test('draft books are not visible by slug', function () {
    $book = Book::factory()->create(['status' => BookStatus::Draft]);

    $this->getJson(route('api.v1.books.show', $book->slug))->assertNotFound();
});

test('book detail lists published durations', function () {
    [$book, $summary] = publishedBook();
    $draftSummary = Summary::factory()->for($book)->create(['duration_minutes' => 10]);
    SummaryTranslation::factory()->for($draftSummary)->create();

    $this->getJson(route('api.v1.books.show', $book->slug))
        ->assertOk()
        ->assertJsonCount(1, 'data.summaries')
        ->assertJsonPath('data.summaries.0.id', $summary->id)
        ->assertJsonPath('data.can_read_full', false);
});

test('guests only receive the preview chapter of premium books and no audio', function () {
    [$book, $summary, $translation] = publishedBook();
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create();

    $this->getJson(route('api.v1.books.summaries.show', [$book->slug, $summary]))
        ->assertOk()
        ->assertJsonPath('data.is_preview', true)
        ->assertJsonCount(1, 'data.chapters')
        ->assertJsonPath('data.chapters.0.title', 'Bab 1')
        ->assertJsonPath('data.locked_chapters_count', 2)
        ->assertJsonPath('data.audio', null)
        ->assertDontSee('Bab 2');
});

test('members without a membership stay on the preview', function () {
    [$book, $summary] = publishedBook();
    $user = User::factory()->create();
    Membership::factory()->revoked()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.books.summaries.show', [$book->slug, $summary]))
        ->assertJsonPath('data.is_preview', true);
});

test('active members read everything and get a signed audio link', function () {
    [$book, $summary, $translation] = publishedBook();
    SummaryAudio::factory()->ready()->for($translation, 'translation')->create();
    $user = User::factory()->create();
    Membership::factory()->for($user)->create();

    $response = $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.books.summaries.show', [$book->slug, $summary]))
        ->assertJsonPath('data.is_preview', false)
        ->assertJsonCount(3, 'data.chapters')
        ->assertJsonPath('data.audio.is_ai_generated', true);

    expect($response->json('data.audio.url'))->toContain('signature=');
});

test('free books are fully readable by guests', function () {
    [$book, $summary] = publishedBook(BookAccessLevel::Free);

    $this->getJson(route('api.v1.books.summaries.show', [$book->slug, $summary]))
        ->assertJsonPath('data.is_preview', false)
        ->assertJsonCount(3, 'data.chapters');
});

test('summaries cannot be read through another book', function () {
    [$book] = publishedBook();
    [, $otherSummary] = publishedBook();

    $this->getJson(route('api.v1.books.summaries.show', [$book->slug, $otherSummary]))->assertNotFound();
});

test('audio links require a signature and current access', function () {
    Storage::fake(SummaryAudioStorage::DISK);
    [, , $translation] = publishedBook();
    Storage::disk(SummaryAudioStorage::DISK)->put('summary-audio/uji.mp3', 'audio');
    $audio = SummaryAudio::factory()->for($translation, 'translation')->create(['status' => AudioStatus::Ready, 'file_path' => 'summary-audio/uji.mp3']);
    $user = User::factory()->create();
    $membership = Membership::factory()->for($user)->create();
    $signedUrl = URL::temporarySignedRoute('api.v1.audio.show', now()->addMinutes(30), ['audio' => $audio->id, 'reader' => $user->id]);

    $this->get(route('api.v1.audio.show', ['audio' => $audio->id, 'reader' => $user->id]))->assertForbidden();
    $this->get($signedUrl)->assertOk();

    $membership->update(['status' => 'revoked']);

    $this->get($signedUrl)->assertNotFound();
});

test('book details include target readers in the language', function () {
    [$book] = publishedBook();
    $book->translations()->where('locale', 'id')->update(['target_readers' => json_encode(['Ingin konsisten', 'Sering menunda'])]);

    $this->getJson(route('api.v1.books.show', $book->slug))
        ->assertOk()
        ->assertJsonPath('data.target_readers', ['Ingin konsisten', 'Sering menunda']);
});

test('related books are chosen automatically by author, sub-category, category and popularity', function () {
    $category = Category::factory()->create();
    $subCategory = SubCategory::factory()->for($category)->create();
    [$book] = publishedBook();
    $book->update(['category_id' => $category->id, 'sub_category_id' => $subCategory->id]);
    $author = $book->authors()->first();

    [$sameAuthor] = publishedBook();
    $sameAuthor->update(['category_id' => Category::factory()->create()->id]);
    $sameAuthor->authors()->sync([$author->id => ['position' => 0]]);
    [$sameSubCategory] = publishedBook();
    $sameSubCategory->update(['category_id' => $category->id, 'sub_category_id' => $subCategory->id]);
    [$popular] = publishedBook();
    $popular->update(['category_id' => $category->id, 'is_popular' => true]);
    [$plain] = publishedBook();
    $plain->update(['category_id' => $category->id, 'rating_count' => 10]);
    [$elsewhere] = publishedBook();
    $elsewhere->update(['category_id' => Category::factory()->create()->id]);
    [$english] = publishedBook(locale: ContentLocale::English);
    $english->update(['category_id' => $category->id]);
    Book::factory()->create(['status' => BookStatus::Draft, 'category_id' => $category->id]);

    $this->getJson(route('api.v1.books.show', $book->slug))
        ->assertOk()
        ->assertJsonCount(4, 'data.related_books')
        ->assertJsonPath('data.related_books.0.slug', $sameAuthor->slug)
        ->assertJsonPath('data.related_books.1.slug', $sameSubCategory->slug)
        ->assertJsonPath('data.related_books.2.slug', $popular->slug)
        ->assertJsonPath('data.related_books.3.slug', $plain->slug);
});

test('related books are capped at six', function () {
    [$book] = publishedBook();

    foreach (range(1, 7) as $ignored) {
        publishedBook()[0]->update(['category_id' => $book->category_id]);
    }

    $this->getJson(route('api.v1.books.show', $book->slug))->assertJsonCount(6, 'data.related_books');
});

test('book details take the author bio from the author profile in the language', function () {
    [$book] = publishedBook();
    $author = $book->authors()->first();
    AuthorTranslation::factory()->for($author)->create(['locale' => ContentLocale::English, 'bio' => 'English bio']);
    AuthorTranslation::factory()->for($author)->create(['locale' => ContentLocale::Indonesian, 'bio' => 'Bio Indonesia']);

    $this->getJson(route('api.v1.books.show', $book->slug))
        ->assertOk()
        ->assertJsonPath('data.author_bio', 'Bio Indonesia')
        ->assertJsonPath('data.author_profiles.0.bio', 'Bio Indonesia');
});

test('cached category counts include a book as soon as it is published', function () {
    $category = Category::factory()->create();
    [$first] = publishedBook();
    $first->update(['category_id' => $category->id]);
    $this->getJson(route('api.v1.categories.index'))->assertJsonPath('data.0.books_count', 1);

    [$second] = publishedBook();
    $second->update(['category_id' => $category->id]);

    $this->getJson(route('api.v1.categories.index'))->assertJsonPath('data.0.books_count', 2);
});

test('cached related books drop a book as soon as it is unpublished', function () {
    $category = Category::factory()->create();
    [$book] = publishedBook();
    [$related] = publishedBook();
    $book->update(['category_id' => $category->id]);
    $related->update(['category_id' => $category->id]);
    $this->getJson(route('api.v1.books.show', $book->slug))->assertJsonPath('data.related_books.0.slug', $related->slug);

    $related->update(['status' => BookStatus::Draft]);

    $this->getJson(route('api.v1.books.show', $book->slug))->assertJsonCount(0, 'data.related_books');
});

test('key points are shown to everyone but the closing reflection only to full readers', function () {
    [$book, $summary, $translation] = publishedBook();
    $translation->update(['key_points' => ['Fokus ke <em>sistem</em>.'], 'reflection' => '<p>Apa yang akan kamu ubah?</p>']);

    $this->getJson(route('api.v1.books.summaries.show', [$book->slug, $summary]))
        ->assertJsonPath('data.key_points', ['Fokus ke <em>sistem</em>.'])
        ->assertJsonPath('data.reflection', null);

    $user = User::factory()->create();
    Membership::factory()->for($user)->create();

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.books.summaries.show', [$book->slug, $summary]))
        ->assertJsonPath('data.reflection', '<p>Apa yang akan kamu ubah?</p>')
        ->assertJsonPath('data.reflection_text', 'Apa yang akan kamu ubah?');
});

test('settings tell the app which versions are still supported', function () {
    config([
        'readora.app.android' => ['minimum_version' => '1.2.0', 'store_url' => 'https://play.google.com/store/apps/details?id=test'],
        'readora.app.ios.minimum_version' => '1.3.0',
        'readora.app.ios.latest_version' => '1.4.0',
    ]);

    $this->getJson(route('api.v1.settings'))
        ->assertOk()
        ->assertJsonPath('data.app.android.minimum_version', '1.2.0')
        ->assertJsonMissingPath('data.app.android.latest_version')
        ->assertJsonPath('data.app.android.store_url', 'https://play.google.com/store/apps/details?id=test')
        ->assertJsonPath('data.app.ios.minimum_version', '1.3.0')
        ->assertJsonPath('data.app.ios.latest_version', '1.4.0');
});

test('settings give the app the site identity an admin saved', function () {
    $settings = app(SettingRepository::class);
    $settings->save(SettingGroup::General, ['site_name' => 'Readora Baru', 'tagline' => 'Baca lebih cepat']);
    $settings->save(SettingGroup::Contact, ['email' => 'halo@readora.test', 'whatsapp' => '+628123456789']);
    $settings->save(SettingGroup::Branding, ['logo' => 'branding/logo.png']);
    $settings->save(SettingGroup::Social, ['instagram' => 'https://instagram.com/readora']);

    $this->getJson(route('api.v1.settings'))
        ->assertOk()
        ->assertJsonPath('data.name', 'Readora Baru')
        ->assertJsonPath('data.tagline', 'Baca lebih cepat')
        ->assertJsonPath('data.logo_url', Storage::disk('public')->url('branding/logo.png'))
        ->assertJsonPath('data.contact.email', 'halo@readora.test')
        ->assertJsonPath('data.contact.whatsapp', '+628123456789')
        ->assertJsonPath('data.social.instagram', 'https://instagram.com/readora')
        ->assertJsonMissingPath('data.social.whatsapp');
});

test('settings never expose the AI configuration', function () {
    config(['services.openai.key' => 'sk-rahasia']);

    $this->getJson(route('api.v1.settings'))
        ->assertOk()
        ->assertDontSee('sk-rahasia')
        ->assertDontSee('openai')
        ->assertDontSee('tts_model');
});
