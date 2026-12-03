<?php

use App\Models\Book;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the catalog with books, category counts, and the total', function () {
    Book::factory()->count(2)->for(Category::factory()->state(['name' => 'Fiction']))->create();
    Book::factory()->for(Category::factory()->state(['name' => 'Career & Business']))->create();
    Category::factory()->create(['name' => 'Empty Category']);

    $response = $this->get(route('catalog'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('welcome')
        ->has('books.data', 3)
        ->where('totalBooks', 3)
        ->where('categories', [
            ['name' => 'Fiction', 'count' => 2],
            ['name' => 'Career & Business', 'count' => 1],
        ])
        ->where('filters', ['search' => null, 'category' => null]));
});

it('filters books by title or author search', function () {
    Book::factory()->create(['title' => 'Atomic Habits', 'author' => 'James Clear']);
    Book::factory()->create(['title' => 'Deep Work', 'author' => 'Cal Newport']);
    Book::factory()->create(['title' => 'Digital Minimalism', 'author' => 'Cal Newport']);

    $response = $this->get(route('catalog', ['search' => 'newport']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('books.data', 2)
        ->where('books.data.0.title', 'Deep Work')
        ->where('books.data.1.title', 'Digital Minimalism')
        ->where('filters.search', 'newport'));
});

it('filters books by main category', function () {
    Book::factory()->for(Category::factory()->state(['name' => 'Culture & Humanity']))->create(['title' => 'Sapiens']);
    Book::factory()->for(Category::factory()->state(['name' => 'Inspiration & Personal Growth']))->create(['title' => 'Atomic Habits']);

    $response = $this->get(route('catalog', ['category' => 'Culture & Humanity']));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('books.data', 1)
        ->where('books.data.0.title', 'Sapiens')
        ->where('filters.category', 'Culture & Humanity'));
});

it('lists featured and popular books before the rest', function () {
    Book::factory()->create(['title' => 'A Regular Book']);
    Book::factory()->create(['title' => 'Z Popular Book', 'is_popular' => true]);
    Book::factory()->create(['title' => 'Z Featured Book', 'is_featured' => true]);

    $response = $this->get(route('catalog'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('books.data.0.title', 'Z Featured Book')
        ->where('books.data.1.title', 'Z Popular Book')
        ->where('books.data.2.title', 'A Regular Book'));
});

it('rejects a search term longer than 100 characters', function () {
    $response = $this->get(route('catalog', ['search' => str_repeat('a', 101)]));

    $response->assertRedirect()->assertSessionHasErrors('search');
});

it('exposes the category names and local cover url without internal cover fields', function () {
    Storage::fake('public');
    $subCategory = SubCategory::factory()->for(Category::factory()->state(['name' => 'Fiction']))->create(['name' => 'Thriller']);
    Book::factory()->for($subCategory->category)->for($subCategory)->create(['cover_image_path' => 'covers/book.png']);

    $response = $this->get(route('catalog'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('books.data.0.category.name', 'Fiction')
        ->where('books.data.0.sub_category.name', 'Thriller')
        ->where('books.data.0.cover_url', Storage::disk('public')->url('covers/book.png'))
        ->missing('books.data.0.cover_image_url')
        ->missing('books.data.0.cover_image_path'));
});

it('exposes no cover url for a book without a stored cover', function () {
    Book::factory()->create(['cover_image_path' => null]);

    $response = $this->get(route('catalog'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('books.data.0.cover_url', null));
});

it('includes the detail fields shown in the book modal', function () {
    Book::factory()->create();

    $response = $this->get(route('catalog'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('books.data.0.source_created_at'));
});
