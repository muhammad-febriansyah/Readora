<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\AuthorNameParser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

test('author text is split into names', function (string $text, array $names) {
    expect((new AuthorNameParser)->parse($text))->toBe($names);
})->with([
    'single' => ['James Clear', ['James Clear']],
    'pair' => ['Chip Heath & Dan Heath', ['Chip Heath', 'Dan Heath']],
    'list' => ['Daniel Kahneman, Olivier Sibony & Cass R. Sunstein', ['Daniel Kahneman', 'Olivier Sibony', 'Cass R. Sunstein']],
    'suffix' => ['Martin Luther King, Jr.', ['Martin Luther King, Jr.']],
    'duplicate' => ['A Person & A Person', ['A Person']],
]);

test('saving a book links its authors in order', function () {
    $this->post(route('admin.books.store'), [
        'author' => 'Chip Heath & Dan Heath',
        'category_id' => Category::factory()->create()->id,
        'status' => 'draft',
        'access_level' => 'premium',
        'translations' => ['id' => ['title' => 'Switch']],
    ])->assertRedirect();

    $book = Book::query()->where('title', 'Switch')->firstOrFail();

    expect($book->authors()->pluck('name')->all())->toBe(['Chip Heath', 'Dan Heath'])
        ->and($book->author)->toBe('Chip Heath & Dan Heath');
});

test('admins can list authors with book counts', function () {
    $author = Author::factory()->create(['name' => 'James Clear']);
    $author->books()->attach(Book::factory()->create(), ['position' => 0]);

    $this->get(route('admin.authors.index', ['search' => 'james']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/authors/index')
            ->has('authors.data', 1)
            ->where('authors.data.0.books_count', 1));
});

test('admins can create an author with a photo and bio', function () {
    Storage::fake('public');

    $this->post(route('admin.authors.store'), [
        'name' => 'James Clear',
        'photo' => UploadedFile::fake()->image('james.jpg'),
        'translations' => ['id' => ['bio' => 'Penulis Atomic Habits']],
    ])->assertRedirect();

    $author = Author::query()->where('slug', 'james-clear')->firstOrFail();

    Storage::disk('public')->assertExists($author->photo_path);
    expect($author->translations()->firstOrFail()->bio)->toBe('Penulis Atomic Habits');
});

test('renaming an author updates the display text of their books', function () {
    $first = Author::factory()->create(['name' => 'Jim Clear', 'slug' => 'jim-clear']);
    $second = Author::factory()->create(['name' => 'Dan Heath', 'slug' => 'dan-heath']);
    $book = Book::factory()->create(['author' => 'Jim Clear & Dan Heath']);
    $book->authors()->attach([$first->id => ['position' => 0], $second->id => ['position' => 1]]);

    $this->put(route('admin.authors.update', $first), ['name' => 'James Clear'])->assertRedirect();

    expect($book->refresh()->author)->toBe('James Clear & Dan Heath')
        ->and($first->refresh()->slug)->toBe('james-clear');
});

test('author names must be single and unique', function (string $name) {
    Author::factory()->create(['name' => 'James Clear', 'slug' => 'james-clear']);

    $this->post(route('admin.authors.store'), ['name' => $name])->assertSessionHasErrors('name');
})->with(['James Clear', 'james clear', 'A Person & B Person', 'A Person, B Person']);

test('authors linked to books cannot be deleted', function () {
    $author = Author::factory()->create();
    $author->books()->attach(Book::factory()->create(), ['position' => 0]);

    $this->delete(route('admin.authors.destroy', $author))->assertRedirect();

    expect(Author::query()->whereKey($author->id)->exists())->toBeTrue();
});

test('unused authors can be deleted with their photo', function () {
    Storage::fake('public');
    $path = UploadedFile::fake()->image('photo.jpg')->store('author-photos', 'public');
    $author = Author::factory()->create(['photo_path' => $path]);

    $this->delete(route('admin.authors.destroy', $author))->assertRedirect(route('admin.authors.index'));

    Storage::disk('public')->assertMissing($path);
    expect(Author::query()->whereKey($author->id)->exists())->toBeFalse();
});

test('non admins cannot manage authors', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.authors.index'))->assertForbidden();
});
