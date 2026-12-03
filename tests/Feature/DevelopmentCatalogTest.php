<?php

use App\Models\Book;
use App\Models\User;

beforeEach(fn () => config(['services.ringkaspaham.enabled' => false]));

test('the catalog does not exist when the development catalog is disabled', function () {
    $this->get(route('catalog'))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('catalog'))->assertNotFound();
});

test('crawled book content is unavailable when the development catalog is disabled', function () {
    $book = Book::factory()->create();

    $this->getJson(route('books.content', $book->slug))->assertNotFound();
});

test('sync commands refuse to run when the development catalog is disabled', function (string $command) {
    $this->artisan($command)->assertFailed();
})->with(['ringkaspaham:sync-books', 'ringkaspaham:sync-covers']);
