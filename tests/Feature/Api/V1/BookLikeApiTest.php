<?php

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\BookLike;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Models\User;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

function likeableBook(BookStatus $status = BookStatus::Published): Book
{
    $book = Book::factory()->create(['status' => $status]);
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create(['locale' => ContentLocale::Indonesian]);

    return $book;
}

test('guests cannot like books', function () {
    $book = likeableBook();

    $this->putJson(route('api.v1.books.like', $book))->assertUnauthorized();
    $this->deleteJson(route('api.v1.books.unlike', $book))->assertUnauthorized();
    $this->getJson(route('api.v1.library.liked'))->assertUnauthorized();
});

test('a book is liked once and the count covers every reader', function () {
    $book = likeableBook();
    BookLike::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id]);
    $this->actingAs(User::factory()->create(), 'sanctum');

    $this->putJson(route('api.v1.books.like', $book))->assertExactJson(['data' => ['is_liked' => true, 'likes_count' => 2]]);
    $this->putJson(route('api.v1.books.like', $book))->assertExactJson(['data' => ['is_liked' => true, 'likes_count' => 2]]);
    $this->getJson(route('api.v1.books.show', $book))->assertJsonPath('data.is_liked', true)->assertJsonPath('data.likes_count', 2);

    $this->deleteJson(route('api.v1.books.unlike', $book))->assertExactJson(['data' => ['is_liked' => false, 'likes_count' => 1]]);
    $this->getJson(route('api.v1.books.show', $book))->assertJsonPath('data.is_liked', false);
});

test('drafts cannot be liked', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->putJson(route('api.v1.books.like', likeableBook(BookStatus::Draft)))
        ->assertNotFound();
});

test('the liked list holds the own published books, latest first', function () {
    $user = User::factory()->create();
    [$first, $second, $draft, $other] = [likeableBook(), likeableBook(), likeableBook(), likeableBook()];

    foreach ([$first, $second, $draft] as $minute => $book) {
        $this->travelTo(now()->addMinutes($minute));
        BookLike::query()->create(['user_id' => $user->id, 'book_id' => $book->id]);
    }

    BookLike::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => $other->id]);
    $draft->update(['status' => BookStatus::Draft]);

    $response = $this->actingAs($user, 'sanctum')->getJson(route('api.v1.library.liked'));

    expect($response->json('data.*.slug'))->toBe([$second->slug, $first->slug]);
});
