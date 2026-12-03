<?php

use App\Enums\BookStatus;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\Book;
use App\Models\BookComment;
use App\Models\CommentReport;
use App\Models\DeviceToken;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

function publishedCommentBook(): Book
{
    return Book::factory()->create(['status' => BookStatus::Published]);
}

test('only live banners are returned in the language', function () {
    Banner::query()->create(['placement' => 'home_top', 'title' => ['id' => 'Promo', 'en' => 'Deal'], 'is_active' => true]);
    Banner::query()->create(['placement' => 'home_top', 'title' => ['id' => 'Mati'], 'is_active' => false]);
    Banner::query()->create(['placement' => 'home_top', 'title' => ['id' => 'Lewat'], 'is_active' => true, 'ends_at' => now()->subDay()]);
    Banner::query()->create(['placement' => 'popup', 'title' => ['id' => 'Popup'], 'is_active' => true]);

    $this->getJson(route('api.v1.banners.index', ['placement' => 'home_top']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Promo');
});

test('admins can create a banner and non admins cannot', function () {
    $this->actingAs(User::factory()->create())->post(route('admin.banners.store'), [])->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.banners.store'), ['placement' => 'home_top', 'title' => ['id' => 'Promo'], 'link_url' => 'https://readora.id/promo', 'is_active' => '1'])
        ->assertRedirect();

    expect(Banner::query()->firstOrFail()->title)->toBe(['id' => 'Promo']);
});

test('banner links must be https', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.banners.store'), ['placement' => 'home_top', 'title' => ['id' => 'Promo'], 'link_url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors('link_url');
});

test('members see announcements and can mark them read', function () {
    $user = User::factory()->create(['created_at' => now()->subDay()]);
    $announcement = Announcement::query()->create(['title' => ['id' => 'Buku baru'], 'body' => ['id' => 'Ada buku baru'], 'published_at' => now()]);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.notifications.index'))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.is_read', false);

    $this->postJson(route('api.v1.notifications.read', $announcement))->assertOk();
    $this->postJson(route('api.v1.notifications.read', $announcement))->assertOk();

    $this->getJson(route('api.v1.notifications.index'))->assertJsonPath('data.0.is_read', true);
});

test('notifications say they are announcements and count the unread ones', function () {
    $user = User::factory()->create(['created_at' => now()->subDay()]);
    $read = Announcement::query()->create(['title' => ['id' => 'Lama'], 'body' => ['id' => 'Isi'], 'published_at' => now()->subHour()]);
    Announcement::query()->create(['title' => ['id' => 'Baru'], 'body' => ['id' => 'Isi'], 'published_at' => now()]);
    DB::table('announcement_reads')->insert(['announcement_id' => $read->id, 'user_id' => $user->id, 'read_at' => now()]);

    $this->actingAs($user, 'sanctum')
        ->getJson(route('api.v1.notifications.index'))
        ->assertOk()
        ->assertJsonPath('data.0.type', 'announcement')
        ->assertJsonPath('data.1.type', 'announcement')
        ->assertJsonPath('meta.unread_count', 1);
});

test('members can mark every notification they can see as read', function () {
    $user = User::factory()->create(['created_at' => now()->subDay()]);
    $other = User::factory()->create(['created_at' => now()->subDay()]);
    $visible = collect(['Satu', 'Dua'])->map(fn (string $title): Announcement => Announcement::query()->create(['title' => ['id' => $title], 'body' => ['id' => 'Isi'], 'published_at' => now()]));
    $beforeJoining = Announcement::query()->create(['title' => ['id' => 'Lama'], 'body' => ['id' => 'Isi'], 'published_at' => now()->subWeek()]);
    $scheduled = Announcement::query()->create(['title' => ['id' => 'Nanti'], 'body' => ['id' => 'Isi'], 'published_at' => now()->addDay()]);
    DB::table('announcement_reads')->insert(['announcement_id' => $visible[0]->id, 'user_id' => $user->id, 'read_at' => now()->subHour()]);

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.notifications.read-all'))
        ->assertOk()
        ->assertExactJson(['data' => ['unread_count' => 0]]);

    expect(DB::table('announcement_reads')->where('user_id', $user->id)->orderBy('announcement_id')->pluck('announcement_id')->all())->toBe($visible->pluck('id')->all())
        ->and(DB::table('announcement_reads')->whereIn('announcement_id', [$beforeJoining->id, $scheduled->id])->exists())->toBeFalse()
        ->and(DB::table('announcement_reads')->where('user_id', $other->id)->exists())->toBeFalse();
    $this->getJson(route('api.v1.notifications.index'))->assertJsonPath('meta.unread_count', 0);
});

test('guests cannot mark notifications as read', function () {
    $this->postJson(route('api.v1.notifications.read-all'))->assertUnauthorized();
});

test('admins can publish announcements', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.announcements.store'), ['title' => ['id' => 'Info'], 'body' => ['id' => 'Isi info']])
        ->assertRedirect(route('admin.announcements.index'));

    expect(Announcement::query()->firstOrFail()->published_at)->not->toBeNull();
});

test('a device token moves to the latest signed in user', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    $this->actingAs($first, 'sanctum')->putJson(route('api.v1.devices.store'), ['token' => 'fcm-token', 'platform' => 'android'])->assertOk();
    $this->actingAs($second, 'sanctum')->putJson(route('api.v1.devices.store'), ['token' => 'fcm-token', 'platform' => 'android'])->assertOk();

    expect(DeviceToken::query()->count())->toBe(1)
        ->and(DeviceToken::query()->firstOrFail()->user_id)->toBe($second->id);
});

test('verified members can comment and everyone can read', function () {
    $book = publishedCommentBook();
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->postJson(route('api.v1.books.comments.store', $book->slug), ['body' => 'Ringkasannya bagus'])
        ->assertCreated()
        ->assertJsonPath('data.is_mine', true);

    $this->getJson(route('api.v1.books.comments.index', $book->slug))->assertJsonCount(1, 'data');
});

test('unverified members cannot comment', function () {
    $book = publishedCommentBook();

    $this->actingAs(User::factory()->unverified()->create(), 'sanctum')
        ->postJson(route('api.v1.books.comments.store', $book->slug), ['body' => 'Ringkasannya bagus'])
        ->assertUnprocessable();
});

test('comment responses do not expose author emails', function () {
    $book = publishedCommentBook();
    $author = User::factory()->create(['email' => 'rahasia@example.test']);
    BookComment::query()->create(['user_id' => $author->id, 'book_id' => $book->id, 'body' => 'Komentar']);

    $this->getJson(route('api.v1.books.comments.index', $book->slug))->assertDontSee('rahasia@example.test');
});

test('hidden comments and comments from deactivated users are not listed', function () {
    $book = publishedCommentBook();
    BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => $book->id, 'body' => 'Tersembunyi', 'is_hidden' => true]);
    BookComment::query()->create(['user_id' => User::factory()->create(['deactivated_at' => now()])->id, 'book_id' => $book->id, 'body' => 'Nonaktif']);

    $this->getJson(route('api.v1.books.comments.index', $book->slug))->assertJsonCount(0, 'data');
});

test('blocked users disappear for the reader', function () {
    $book = publishedCommentBook();
    $author = User::factory()->create();
    BookComment::query()->create(['user_id' => $author->id, 'book_id' => $book->id, 'body' => 'Komentar']);
    $reader = User::factory()->create();

    $this->actingAs($reader, 'sanctum')->putJson(route('api.v1.blocks.store', $author))->assertOk();
    $this->getJson(route('api.v1.books.comments.index', $book->slug))->assertJsonCount(0, 'data');

    $this->deleteJson(route('api.v1.blocks.destroy', $author))->assertOk();
    $this->getJson(route('api.v1.books.comments.index', $book->slug))->assertJsonCount(1, 'data');
});

test('members can report comments but not their own', function () {
    $book = publishedCommentBook();
    $author = User::factory()->create();
    $comment = BookComment::query()->create(['user_id' => $author->id, 'book_id' => $book->id, 'body' => 'Komentar']);

    $this->actingAs($author, 'sanctum')->postJson(route('api.v1.comments.report', $comment), ['reason' => 'spam'])->assertNotFound();
    $this->actingAs(User::factory()->create(), 'sanctum')->postJson(route('api.v1.comments.report', $comment), ['reason' => 'spam'])->assertOk();

    expect(CommentReport::query()->count())->toBe(1);
});

test('members cannot delete another member comment', function () {
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => publishedCommentBook()->id, 'body' => 'Komentar']);

    $this->actingAs(User::factory()->create(), 'sanctum')->deleteJson(route('api.v1.comments.destroy', $comment))->assertNotFound();

    expect(BookComment::query()->whereKey($comment->id)->exists())->toBeTrue();
});

test('admins can moderate reported comments', function () {
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => publishedCommentBook()->id, 'body' => 'Komentar buruk']);
    CommentReport::query()->create(['book_comment_id' => $comment->id, 'user_id' => User::factory()->create()->id, 'reason' => 'spam']);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.comments.index', ['state' => 'reported']))
        ->assertInertia(fn (Assert $page) => $page->component('admin/comments/index')->has('comments.data', 1)->where('comments.data.0.reports_count', 1));

    $this->post(route('admin.comments.toggle', $comment))->assertRedirect();
    expect($comment->refresh()->is_hidden)->toBeTrue();

    $this->post(route('admin.comments.toggle', $comment))->assertRedirect();
    expect($comment->refresh()->is_hidden)->toBeFalse()->and(CommentReport::query()->count())->toBe(0);
});

test('admins see the latest report reasons for each comment', function () {
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => publishedCommentBook()->id, 'body' => 'Komentar buruk']);

    foreach (['spam', 'kasar', 'menipu', 'promosi'] as $minutesAgo => $reason) {
        $report = CommentReport::query()->create(['book_comment_id' => $comment->id, 'user_id' => User::factory()->create(['name' => "Pelapor {$reason}"])->id, 'reason' => $reason]);
        $report->forceFill(['created_at' => now()->subMinutes(10 - $minutesAgo)])->save();
    }

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.comments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('comments.data.0.reports_count', 4)
            ->has('comments.data.0.reports', 3)
            ->where('comments.data.0.reports.0.reason', 'promosi')
            ->where('comments.data.0.reports.0.reporter', 'Pelapor promosi')
            ->where('comments.data.0.reports.2.reason', 'kasar'));
});

test('admins can dismiss reports and keep the comment visible', function () {
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => publishedCommentBook()->id, 'body' => 'Komentar wajar']);
    CommentReport::query()->create(['book_comment_id' => $comment->id, 'user_id' => User::factory()->create()->id, 'reason' => 'salah paham']);
    $otherComment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => publishedCommentBook()->id, 'body' => 'Lain']);
    CommentReport::query()->create(['book_comment_id' => $otherComment->id, 'user_id' => User::factory()->create()->id, 'reason' => 'spam']);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.comments.reports.destroy', $comment))
        ->assertRedirect()
        ->assertInertiaFlash('toast.message', 'Laporan diabaikan.');

    expect($comment->refresh()->is_hidden)->toBeFalse()
        ->and($comment->reports()->count())->toBe(0)
        ->and($otherComment->reports()->count())->toBe(1);
});

test('non admins cannot dismiss comment reports', function () {
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => publishedCommentBook()->id, 'body' => 'Komentar']);
    CommentReport::query()->create(['book_comment_id' => $comment->id, 'user_id' => User::factory()->create()->id, 'reason' => 'spam']);

    $this->actingAs(User::factory()->create())->delete(route('admin.comments.reports.destroy', $comment))->assertForbidden();

    expect($comment->reports()->count())->toBe(1);
});

test('members only see the users they blocked', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00:00', 'Asia/Jakarta'));
    $reader = User::factory()->create();
    $blocked = User::factory()->create(['name' => 'Diblokir', 'email' => 'rahasia@example.test']);
    $this->actingAs(User::factory()->create(), 'sanctum')->putJson(route('api.v1.blocks.store', $reader))->assertOk();

    $this->actingAs($reader, 'sanctum')->putJson(route('api.v1.blocks.store', $blocked))->assertOk();

    $this->getJson(route('api.v1.blocks.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0', ['id' => $blocked->id, 'name' => 'Diblokir', 'avatar_url' => null, 'blocked_at' => '2026-12-03T10:00:00+07:00'])
        ->assertJsonPath('meta.total', 1);
});

test('guests cannot list blocked users', function () {
    $this->getJson(route('api.v1.blocks.index'))->assertUnauthorized();
});

test('comments include the avatar of the author', function () {
    $book = publishedCommentBook();
    $author = User::factory()->create();
    $author->forceFill(['avatar' => 'avatars/penulis.jpg'])->save();
    BookComment::query()->create(['user_id' => $author->id, 'book_id' => $book->id, 'body' => 'Komentar']);

    $this->getJson(route('api.v1.books.comments.index', $book->slug))
        ->assertJsonPath('data.0.author.avatar_url', $author->avatar_url);
});
