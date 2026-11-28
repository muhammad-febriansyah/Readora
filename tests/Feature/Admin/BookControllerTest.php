<?php

use App\Actions\Books\DownloadBookCoversAction;
use App\Actions\Books\SyncRingkasPahamBooksAction;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Author;
use App\Models\AuthorTranslation;
use App\Models\Book;
use App\Models\BookTranslation;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\BookRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function validBookPayload(array $overrides = []): array
{
    return [
        'author' => 'James Clear',
        'category_id' => Category::factory()->create()->id,
        'status' => 'draft',
        'access_level' => 'premium',
        'translations' => [
            'id' => ['title' => 'Kebiasaan Atomik', 'overview' => 'Ringkasan Indonesia'],
            'en' => ['title' => 'Atomic Habits', 'overview' => 'English overview'],
        ],
        ...$overrides,
    ];
}

it('redirects guests away from book management', function () {
    $this->get(route('admin.books.index'))->assertRedirect(route('login'));
});

it('forbids regular users from managing books', function () {
    $user = User::factory()->create();
    $book = Book::factory()->create();

    $this->actingAs($user)->get(route('admin.books.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.books.store'), validBookPayload())->assertForbidden();
    $this->actingAs($user)->delete(route('admin.books.destroy', $book))->assertForbidden();

    $this->assertModelExists($book);
});

it('lists books and filters by translated title, category, and status', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $match = Book::factory()->for($category)->create(['title' => 'Atomic Habits', 'status' => BookStatus::Published]);
    BookTranslation::factory()->for($match)->create(['title' => 'Kebiasaan Atomik']);
    Book::factory()->create(['title' => 'Deep Work']);

    $response = $this->actingAs($admin)->get(route('admin.books.index', [
        'search' => 'kebiasaan',
        'category' => $category->id,
        'status' => 'published',
    ]));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/books/index')
        ->has('books.data', 1)
        ->where('books.data.0.title', 'Atomic Habits')
        ->where('books.data.0.locales', ['id']));
});

it('creates a book in several languages with a generated unique slug', function () {
    Book::factory()->create(['slug' => 'kebiasaan-atomik']);

    $response = $this->actingAs(User::factory()->admin()->create())->post(route('admin.books.store'), validBookPayload([
        'translations' => [
            'en' => ['title' => 'Atomic Habits'],
            'id' => [
                'title' => 'Kebiasaan Atomik',
                'learning_points' => "Poin satu\n\n  Poin dua  ",
                'tags' => 'kebiasaan, produktivitas,',
            ],
            'ms' => ['title' => ''],
        ],
    ]));

    $book = Book::query()->latest('id')->first();
    $response->assertRedirect(route('admin.books.setup', $book));
    expect($book)
        ->slug->toBe('kebiasaan-atomik-2')
        ->title->toBe('Kebiasaan Atomik')
        ->managed_at->not->toBeNull();
    expect($book->translations()->count())->toBe(2);
    expect($book->translations()->where('locale', 'id')->first())
        ->learning_points->toBe(['Poin satu', 'Poin dua'])
        ->tags->toBe(['kebiasaan', 'produktivitas']);
});

it('replaces and removes the cover file', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create(['cover_image_path' => 'covers/old.jpg']);
    Storage::disk('public')->put('covers/old.jpg', 'old');

    $this->actingAs($admin)->put(route('admin.books.update', $book), validBookPayload([
        'cover' => UploadedFile::fake()->image('cover.png'),
    ]))->assertSessionHasNoErrors();

    $newPath = $book->refresh()->cover_image_path;
    expect($newPath)->toStartWith('book-covers/');
    Storage::disk('public')->assertMissing('covers/old.jpg');
    Storage::disk('public')->assertExists($newPath);

    $this->actingAs($admin)->put(route('admin.books.update', $book), validBookPayload(['remove_cover' => '1']));

    expect($book->refresh()->cover_image_path)->toBeNull();
    Storage::disk('public')->assertMissing($newPath);
});

it('rejects invalid book data', function (Closure $overrides, string $errorField) {
    $response = $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.books.store'), validBookPayload($overrides()));

    $response->assertSessionHasErrors($errorField);
    expect(Book::count())->toBe(0);
})->with([
    'no title in any language' => [fn () => ['translations' => ['id' => ['title' => '']]], 'translations'],
    'content without title' => [fn () => ['translations' => ['id' => ['title' => 'Judul'], 'en' => ['title' => '', 'overview' => 'Isi']]], 'translations.en.title'],
    'unsupported language' => [fn () => ['translations' => ['fr' => ['title' => 'Titre']]], 'translations'],
    'sub category of another category' => [fn () => ['sub_category_id' => SubCategory::factory()->create()->id], 'sub_category_id'],
    'invalid slug' => [fn () => ['slug' => 'Slug Tidak Valid'], 'slug'],
    'svg cover' => [fn () => ['cover' => UploadedFile::fake()->createWithContent('cover.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')], 'cover'],
    'publishing a new book' => [fn () => ['status' => 'published'], 'status'],
]);

it('does not allow blanking the title of a saved language', function () {
    $book = Book::factory()->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::English]);

    $response = $this->actingAs(User::factory()->admin()->create())->put(route('admin.books.update', $book), validBookPayload([
        'translations' => ['id' => ['title' => 'Judul'], 'en' => ['title' => '']],
    ]));

    $response->assertSessionHasErrors('translations.en.title');
});

it('publishes a book only when it has a published summary', function () {
    $admin = User::factory()->admin()->create();
    $book = Book::factory()->create();
    $summary = Summary::factory()->for($book)->create();
    SummaryTranslation::factory()->for($summary)->create();

    $this->actingAs($admin)->put(route('admin.books.update', $book), validBookPayload(['status' => 'published']))
        ->assertSessionHasErrors('status');

    $summary->translations()->first()->update(['status' => 'published']);

    $this->actingAs($admin)->put(route('admin.books.update', $book), validBookPayload(['status' => 'published']))
        ->assertSessionHasNoErrors();
    expect($book->refresh()->status)->toBe(BookStatus::Published);
});

it('deletes a book with its content and cover', function () {
    Storage::fake('public');
    Storage::disk('public')->put('book-covers/book.png', 'cover');
    $book = Book::factory()->create(['cover_image_path' => 'book-covers/book.png']);
    $translation = BookTranslation::factory()->for($book)->create();
    $summary = Summary::factory()->for($book)->create();

    $this->actingAs(User::factory()->admin()->create())->delete(route('admin.books.destroy', $book))
        ->assertRedirect(route('admin.books.index'));

    $this->assertModelMissing($book);
    $this->assertModelMissing($translation);
    $this->assertModelMissing($summary);
    Storage::disk('public')->assertMissing('book-covers/book.png');
});

it('keeps the list filters after deleting a book from the list', function () {
    $book = Book::factory()->create();
    $listUrl = route('admin.books.index', ['search' => 'habit', 'page' => 2]);

    $this->actingAs(User::factory()->admin()->create())
        ->from($listUrl)
        ->delete(route('admin.books.destroy', $book))
        ->assertRedirect($listUrl);

    $this->from(route('admin.books.edit', Book::factory()->create()))
        ->delete(route('admin.books.destroy', Book::query()->latest('id')->first()))
        ->assertRedirect(route('admin.books.index'));
});

it('removes a language with its summaries and unpublishes an emptied book', function () {
    $book = Book::factory()->create(['status' => BookStatus::Published]);
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $english = BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::English]);
    $summary = Summary::factory()->for($book)->create();
    $englishSummary = SummaryTranslation::factory()->published()->for($summary)->create(['locale' => ContentLocale::English]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.books.translations.destroy', [$book, 'en']))
        ->assertRedirect(route('admin.books.edit', $book));

    $this->assertModelMissing($english);
    $this->assertModelMissing($englishSummary);
    expect($book->refresh()->status)->toBe(BookStatus::Draft);
});

it('refuses to remove the last language of a book', function () {
    $book = Book::factory()->create();
    $translation = BookTranslation::factory()->for($book)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.books.translations.destroy', [$book, 'id']))
        ->assertSessionHasErrors('translations');

    $this->assertModelExists($translation);
});

it('does not let the catalog sync overwrite a book edited by an admin', function () {
    Sleep::fake();
    fakeRingkasPahamCatalog(2);
    app(SyncRingkasPahamBooksAction::class)->handle();
    Book::where('slug', 'book-0001')->update(['title' => 'Judul Admin', 'managed_at' => now()]);
    Book::where('slug', 'book-0002')->update(['title' => 'Judul Lama']);

    app(SyncRingkasPahamBooksAction::class)->handle();

    expect(Book::where('slug', 'book-0001')->value('title'))->toBe('Judul Admin');
    expect(Book::where('slug', 'book-0002')->value('title'))->toBe('Book 2');
});

it('counts synced catalog books at once despite the cached book count', function () {
    Sleep::fake();
    Book::factory()->create();
    expect(app(BookRepository::class)->count())->toBe(1);

    fakeRingkasPahamCatalog(2);
    app(SyncRingkasPahamBooksAction::class)->handle();

    expect(app(BookRepository::class)->count())->toBe(3);
});

it('does not let the cover sync replace a cover managed by an admin', function () {
    Sleep::fake();
    Storage::fake('public');
    fakeRingkasPahamCatalog(1, 'https://ringkaspaham.test/storage/v1/object/public/covers');
    Http::fake(['ringkaspaham.test/storage/*' => Http::response(UploadedFile::fake()->image('cover.png')->getContent())]);
    $book = Book::factory()->create([
        'slug' => 'book-0001',
        'cover_image_path' => 'book-covers/admin.png',
        'managed_at' => now(),
    ]);

    $summary = app(DownloadBookCoversAction::class)->handle();

    expect($summary)->pending->toBe(0);
    expect($book->refresh()->cover_image_path)->toBe('book-covers/admin.png');
});

it('saves target readers per language', function () {
    $book = Book::factory()->create();

    $this->actingAs(User::factory()->admin()->create())->put(route('admin.books.update', $book), validBookPayload([
        'translations' => [
            'id' => ['title' => 'Kebiasaan Atomik', 'target_readers' => "Ingin konsisten\n\n  Sering menunda  "],
        ],
    ]))->assertSessionHasNoErrors();

    expect($book->translations()->where('locale', 'id')->first()->target_readers)->toBe(['Ingin konsisten', 'Sering menunda']);

    $this->get(route('admin.books.edit', $book))->assertInertia(fn (Assert $page) => $page->where('book.translations.id.target_readers', "Ingin konsisten\nSering menunda"));
});

it('ignores related book picks sent with the form', function () {
    $book = Book::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.update', $book), validBookPayload(['related_book_ids' => [Book::factory()->create()->id]]))
        ->assertSessionHasNoErrors();

    expect(Schema::hasTable('book_related'))->toBeFalse();
});

it('previews the automatic related books on the book form', function () {
    $category = Category::factory()->create();
    $book = Book::factory()->for($category)->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $related = Book::factory()->for($category)->create(['title' => 'Sesama Kategori', 'status' => BookStatus::Published]);
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($related))->create(['locale' => ContentLocale::Indonesian]);
    Book::factory()->for($category)->create(['title' => 'Masih Draft', 'status' => BookStatus::Draft]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.edit', $book))
        ->assertInertia(fn (Assert $page) => $page
            ->where('relatedPreview.locale', 'id')
            ->has('relatedPreview.books', 1)
            ->where('relatedPreview.books.0.title', 'Sesama Kategori'));
});

it('looks up books by title or author for pickers', function () {
    $admin = User::factory()->admin()->create();
    $match = Book::factory()->for(Category::factory()->create(['name' => 'Produktivitas']))->create(['title' => 'Atomic Habits', 'author' => 'James Clear', 'cover_image_path' => 'book-covers/atomic.jpg']);
    $summary = Summary::factory()->for($match)->create();
    SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::Indonesian]);
    SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::English]);
    Book::factory()->create(['title' => 'Atomic Design', 'author' => 'Brad Frost']);
    Book::factory()->create(['title' => 'Deep Work', 'author' => 'Cal Newport']);

    $this->actingAs($admin)
        ->getJson(route('admin.books.lookup', ['search' => 'atomic habits']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta', ['total' => 1, 'current_page' => 1, 'last_page' => 1, 'from' => 1, 'to' => 1])
        ->assertJsonPath('data.0', [
            'id' => $match->id,
            'title' => 'Atomic Habits',
            'author' => 'James Clear',
            'status' => 'draft',
            'cover_url' => Storage::disk('public')->url('book-covers/atomic.jpg'),
            'category' => 'Produktivitas',
            'summaries_count' => 2,
        ]);

    $this->actingAs($admin)->getJson(route('admin.books.lookup', ['search' => 'newport']))->assertJsonPath('data.0.title', 'Deep Work');
});

it('pages through all books in the picker and filters them', function () {
    $admin = User::factory()->admin()->create();
    $business = Category::factory()->create();
    Book::factory()->count(30)->create(['category_id' => Category::factory()->create()->id]);
    $published = Book::factory()->for($business)->create(['title' => 'Zero to One', 'status' => BookStatus::Published]);
    $withSummary = Book::factory()->for($business)->create(['title' => 'Zig Ziglar']);
    SummaryTranslation::factory()->for(Summary::factory()->for($withSummary))->create();

    $this->actingAs($admin)->getJson(route('admin.books.lookup'))
        ->assertJsonCount(25, 'data')
        ->assertJsonPath('meta', ['total' => 32, 'current_page' => 1, 'last_page' => 2, 'from' => 1, 'to' => 25]);
    $this->getJson(route('admin.books.lookup', ['page' => 2]))->assertJsonCount(7, 'data')->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.from', 26);

    $this->getJson(route('admin.books.lookup', ['category' => $business->id]))->assertJsonPath('meta.total', 2);
    $this->getJson(route('admin.books.lookup', ['status' => 'published']))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $published->id);
    $this->getJson(route('admin.books.lookup', ['summaries' => 'some']))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $withSummary->id);
    $this->getJson(route('admin.books.lookup', ['summaries' => 'none']))->assertJsonPath('meta.total', 31);
    $this->getJson(route('admin.books.lookup', ['status' => 'archived']))->assertUnprocessable();
});

it('forbids regular users from looking up books', function () {
    $this->actingAs(User::factory()->create())->getJson(route('admin.books.lookup'))->assertForbidden();
});

it('shows the author profile bios on the book form instead of a per-book bio', function () {
    $book = Book::factory()->create();
    BookTranslation::factory()->for($book)->create(['locale' => ContentLocale::Indonesian]);
    $author = Author::factory()->create(['name' => 'James Clear']);
    $book->authors()->attach($author, ['position' => 0]);
    AuthorTranslation::factory()->for($author)->create(['locale' => ContentLocale::Indonesian, 'bio' => 'Penulis Atomic Habits.']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.books.edit', $book))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('book.translations.id.author_bio')
            ->where('book.author_profiles', [['id' => $author->id, 'name' => 'James Clear', 'bios' => ['id' => 'Penulis Atomic Habits.']]]));
});

it('ignores a per-book author bio submitted with the form', function () {
    $book = Book::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.books.update', $book), validBookPayload(['translations' => ['id' => ['title' => 'Judul', 'author_bio' => 'Tidak disimpan']]]))
        ->assertSessionHasErrors('translations.id');
});
