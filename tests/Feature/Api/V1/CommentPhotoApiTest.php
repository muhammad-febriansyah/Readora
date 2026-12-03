<?php

use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\CommentPhoto;
use App\Models\CommentReaction;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('public');
    $this->withHeader('Accept-Language', 'id');
});

function commentableBook(): Book
{
    $book = Book::factory()->create(['status' => BookStatus::Published]);
    SummaryTranslation::factory()->published()->for(Summary::factory()->for($book))->create(['locale' => ContentLocale::Indonesian]);

    return $book;
}

/**
 * @param  array<string, mixed>  $data
 */
function sendComment(Book $book, array $data): TestResponse
{
    return test()->post(route('api.v1.books.comments.store', $book), $data, ['Accept' => 'application/json']);
}

function damagedPhoto(): UploadedFile
{
    $image = UploadedFile::fake()->image('whole.png', 40, 30);

    return UploadedFile::fake()->createWithContent('b.png', substr((string) $image->get(), 0, 40));
}

function trustedMember(): User
{
    $user = User::factory()->create();
    $user->forceFill(['photos_trusted_at' => now(), 'community_rules_accepted_at' => now()])->save();

    return $user;
}

test('comments keep emoji', function () {
    $book = commentableBook();
    $this->actingAs(User::factory()->create(), 'sanctum');

    sendComment($book, ['body' => 'Pas banget 🌧️📚'])->assertCreated()->assertJsonPath('data.body', 'Pas banget 🌧️📚')->assertJsonPath('data.photos', []);
});

test('a photo is drawn again, smaller and without the data of the camera', function () {
    $book = commentableBook();
    $this->actingAs(trustedMember(), 'sanctum');
    $image = imagecreatetruecolor(2400, 1200);
    ob_start();
    imagejpeg($image);
    $jpeg = (string) ob_get_clean();
    // A comment segment stands in for the metadata of a phone.
    $secret = 'GPS -6.2088, 106.8456';
    $jpeg = substr($jpeg, 0, 2)."\xFF\xFE".pack('n', strlen($secret) + 2).$secret.substr($jpeg, 2);

    sendComment($book, ['photos' => [UploadedFile::fake()->createWithContent('foto.jpg', $jpeg)]])
        ->assertCreated()
        ->assertJsonPath('data.photos.0.width', 1600)
        ->assertJsonPath('data.photos.0.height', 800)
        ->assertJsonPath('data.photos.0.is_pending', false);

    $photo = CommentPhoto::query()->sole();
    $stored = (string) Storage::disk('public')->get($photo->path);
    expect($photo->path)->toEndWith('.webp')->and($stored)->not->toContain('GPS')->and(substr($stored, 8, 4))->toBe('WEBP');
});

test('photos of new senders wait for an admin and only they see them', function () {
    $book = commentableBook();
    $sender = User::factory()->create();
    $this->actingAs($sender, 'sanctum');

    sendComment($book, ['body' => 'Lihat', 'photos' => [UploadedFile::fake()->image('a.png', 40, 30)], 'accept_rules' => true])
        ->assertCreated()
        ->assertJsonPath('data.photos.0.is_pending', true);
    $this->getJson(route('api.v1.books.comments.index', $book))->assertJsonCount(1, 'data.0.photos');

    $this->actingAs(User::factory()->create(), 'sanctum');
    $this->getJson(route('api.v1.books.comments.index', $book))->assertJsonCount(1, 'data')->assertJsonPath('data.0.photos', []);
});

test('a comment without text stays away from others until its photo is approved', function () {
    $book = commentableBook();
    $this->actingAs(User::factory()->create(), 'sanctum');
    sendComment($book, ['photos' => [UploadedFile::fake()->image('a.png', 40, 30)], 'accept_rules' => true])->assertCreated();

    $this->actingAs(User::factory()->create(), 'sanctum');
    $this->getJson(route('api.v1.books.comments.index', $book))->assertJsonCount(0, 'data');

    CommentPhoto::query()->update(['approved_at' => now()]);
    $this->getJson(route('api.v1.books.comments.index', $book))->assertJsonCount(1, 'data');
});

test('the community rules are accepted once, with the first photo', function () {
    $book = commentableBook();
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');
    $photo = fn (): UploadedFile => UploadedFile::fake()->image('a.png', 40, 30);

    sendComment($book, ['photos' => [$photo()]])->assertUnprocessable()->assertJsonValidationErrors('accept_rules');
    sendComment($book, ['photos' => [$photo()], 'accept_rules' => true])->assertCreated();
    sendComment($book, ['photos' => [$photo()]])->assertCreated();
    $this->getJson(route('api.v1.me.show'))->assertJsonPath('data.has_accepted_community_rules', true);
});

test('unsafe or oversized uploads are refused and leave no files', function (Closure $photos, string $field) {
    $this->actingAs(trustedMember(), 'sanctum');

    sendComment(commentableBook(), ['body' => 'Lihat', 'photos' => $photos()])->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(BookComment::query()->count())->toBe(0)->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'too many' => [fn () => array_fill(0, 4, UploadedFile::fake()->image('a.png', 40, 30)), 'photos'],
    'not an image' => [fn () => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], 'photos.0'],
    'a script named like a photo' => [fn () => [UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')], 'photos.0'],
    'too heavy' => [fn () => [UploadedFile::fake()->image('a.png', 40, 30)->size(5121)], 'photos.0'],
    'a damaged second photo' => [fn () => [UploadedFile::fake()->image('a.png', 40, 30), damagedPhoto()], 'photos.1'],
]);

test('a comment needs text or a photo', function () {
    $this->actingAs(trustedMember(), 'sanctum');

    sendComment(commentableBook(), [])->assertUnprocessable()->assertJsonValidationErrors('body');
});

test('photos are limited each day', function () {
    $book = commentableBook();
    $user = trustedMember();
    $comment = BookComment::query()->create(['user_id' => $user->id, 'book_id' => $book->id, 'body' => 'Lama']);

    foreach (range(1, 29) as $number) {
        $comment->photos()->create(['path' => "comment-photos/{$number}.webp", 'width' => 1, 'height' => 1]);
    }

    $this->actingAs($user, 'sanctum');
    $photo = fn (): UploadedFile => UploadedFile::fake()->image('a.png', 40, 30);
    sendComment($book, ['photos' => [$photo(), $photo()]])->assertUnprocessable()->assertJsonValidationErrors('photos');
    sendComment($book, ['photos' => [$photo()]])->assertCreated();
});

test('photo files go with their comment, their author, and their book', function (string $what) {
    $book = commentableBook();
    $user = trustedMember();
    $this->actingAs($user, 'sanctum');
    sendComment($book, ['photos' => [UploadedFile::fake()->image('a.png', 40, 30)]])->assertCreated();
    expect(Storage::disk('public')->allFiles('comment-photos'))->toHaveCount(1);

    match ($what) {
        'comment' => $this->deleteJson(route('api.v1.comments.destroy', BookComment::query()->sole()))->assertOk(),
        'author' => $user->delete(),
        'book' => $book->delete(),
    };

    expect(Storage::disk('public')->allFiles('comment-photos'))->toBe([]);
})->with(['comment', 'author', 'book']);

test('reactions are put and taken back, the most used first', function () {
    $book = commentableBook();
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'body' => 'Bagus']);
    $reader = User::factory()->create();
    CommentReaction::query()->create(['book_comment_id' => $comment->id, 'user_id' => User::factory()->create()->id, 'type' => 'fire']);
    $this->actingAs($reader, 'sanctum');
    $react = fn (string $type, bool $isOn) => $this->putJson(route('api.v1.comments.react', $comment), ['type' => $type, 'is_on' => $isOn]);

    $react('love', true)->assertOk();
    $react('fire', true);
    $react('fire', true)->assertExactJson(['data' => [
        ['type' => 'fire', 'emoji' => '🔥', 'count' => 2, 'is_mine' => true],
        ['type' => 'love', 'emoji' => '❤️', 'count' => 1, 'is_mine' => true],
    ]]);
    $react('love', false)->assertJsonCount(1, 'data');

    $this->getJson(route('api.v1.books.comments.index', $book))->assertJsonPath('data.0.reactions.0.count', 2);
});

test('reactions are refused when unknown or on comments the reader cannot see', function () {
    $author = User::factory()->create();
    $comment = BookComment::query()->create(['user_id' => $author->id, 'book_id' => commentableBook()->id, 'body' => 'Bagus']);
    $reader = User::factory()->create();
    $this->actingAs($reader, 'sanctum');

    $this->putJson(route('api.v1.comments.react', $comment), ['type' => 'angry', 'is_on' => true])->assertUnprocessable();

    UserBlock::query()->create(['user_id' => $reader->id, 'blocked_user_id' => $author->id]);
    $this->putJson(route('api.v1.comments.react', $comment), ['type' => 'love', 'is_on' => true])->assertNotFound();
});

test('three reports hide a comment until an admin has looked at it', function () {
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => commentableBook()->id, 'body' => 'Spam']);
    $report = function (User $user) use ($comment): void {
        $this->actingAs($user, 'sanctum')->postJson(route('api.v1.comments.report', $comment), ['reason' => 'Spam atau promosi'])->assertOk();
    };
    [$first, $second, $third] = User::factory()->count(3)->create();

    $report($first);
    $report($first);
    $report($second);
    expect($comment->refresh()->is_hidden)->toBeFalse();

    $report($third);
    expect($comment->refresh()->is_hidden)->toBeTrue();
});

test('the query count of the comments does not grow with photos and reactions', function () {
    $book = commentableBook();
    $make = function () use ($book): void {
        $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'body' => 'Bagus']);
        $comment->photos()->create(['path' => fake()->uuid().'.webp', 'width' => 1, 'height' => 1, 'approved_at' => now()]);
        CommentReaction::query()->create(['book_comment_id' => $comment->id, 'user_id' => $comment->user_id, 'type' => 'love']);
    };
    $count = function () use ($book): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('api.v1.books.comments.index', $book))->assertOk();

        return count(DB::getQueryLog());
    };
    $make();
    $baseline = $count();
    foreach (range(1, 8) as $ignored) {
        $make();
    }

    expect($count())->toBeLessThanOrEqual($baseline);
});
