<?php

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Enums\DeepDiveStatus;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\DeepDiveReport;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\CoverColor;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->withHeader('Accept-Language', 'id');
});

function detailBook(BookStatus $status = BookStatus::Published): Book
{
    $book = Book::factory()->create(['status' => $status, 'cover_image_path' => null]);
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create(['locale' => ContentLocale::Indonesian]);

    return $book;
}

function commentOn(Book $book, ?User $user = null, bool $isHidden = false): BookComment
{
    return BookComment::query()->create(['user_id' => ($user ?? User::factory()->create())->id, 'book_id' => $book->id, 'body' => 'Bagus', 'is_hidden' => $isHidden]);
}

test('the detail has the cover color', function () {
    $this->getJson(route('api.v1.books.show', detailBook()))->assertJsonPath('data.cover_color', CoverColor::FALLBACK);
});

test('the detail counts the comments the reader would see in the list', function () {
    $book = detailBook();
    $blocked = User::factory()->create();
    $reader = User::factory()->create();
    commentOn($book);
    commentOn($book, $blocked);
    commentOn($book, isHidden: true);
    commentOn($book, User::factory()->create(['deactivated_at' => now()]));
    commentOn(detailBook());
    UserBlock::query()->create(['user_id' => $reader->id, 'blocked_user_id' => $blocked->id]);

    $this->getJson(route('api.v1.books.show', $book))->assertJsonPath('data.comments_count', 2);

    $this->actingAs($reader, 'sanctum');
    $this->getJson(route('api.v1.books.show', $book))->assertJsonPath('data.comments_count', 1);
    $this->getJson(route('api.v1.books.comments.index', $book))->assertJsonPath('meta.total', 1);
});

test('the detail tells whether a deep dive is published in the language', function (DeepDiveStatus $status, string $locale, bool $expected) {
    $book = detailBook();
    DeepDiveReport::query()->create(['book_id' => $book->id, 'locale' => $locale, 'status' => $status, 'content' => 'Isi']);

    $this->getJson(route('api.v1.books.show', $book))->assertJsonPath('data.has_deep_dive', $expected);
})->with([
    'published' => [DeepDiveStatus::Published, 'id', true],
    'not published' => [DeepDiveStatus::Generating, 'id', false],
    'other language' => [DeepDiveStatus::Published, 'en', false],
]);

test('drafts can be saved and commented on in the preview catalog only', function (bool $isPreview, int $status) {
    config(['readora.preview_catalog' => $isPreview]);
    $book = detailBook(BookStatus::Draft);
    $this->actingAs(User::factory()->create(), 'sanctum');

    $this->getJson(route('api.v1.books.comments.index', $book))->assertStatus($status);
    $this->putJson(route('api.v1.library.saved.store', $book))->assertStatus($status);
    expect($this->postJson(route('api.v1.books.comments.store', $book), ['body' => 'Bagus'])->isSuccessful())->toBe($isPreview);
})->with(['preview' => [true, 200], 'normal' => [false, 404]]);
