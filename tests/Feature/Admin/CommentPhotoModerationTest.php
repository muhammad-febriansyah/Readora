<?php

use App\Models\Book;
use App\Models\BookComment;
use App\Models\CommentPhoto;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());
});

function photoComment(bool $isApproved = false): BookComment
{
    $comment = BookComment::query()->create(['user_id' => User::factory()->create()->id, 'book_id' => Book::factory()->create()->id, 'body' => 'Lihat']);
    Storage::disk('public')->put("comment-photos/{$comment->id}.webp", 'photo');
    $comment->photos()->create(['path' => "comment-photos/{$comment->id}.webp", 'width' => 40, 'height' => 30, 'approved_at' => $isApproved ? now() : null]);

    return $comment;
}

test('admins can filter comments whose photos wait for approval', function () {
    photoComment(isApproved: true);
    $pending = photoComment();

    $this->get(route('admin.comments.index', ['state' => 'photos']))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('comments.data', 1)
        ->where('comments.data.0.id', $pending->id)
        ->where('comments.data.0.photos.0.is_pending', true));
});

test('approving shows the photos and trusts the author', function () {
    $comment = photoComment();

    $this->post(route('admin.comments.photos.approve', $comment))->assertRedirect();

    expect(CommentPhoto::query()->sole()->approved_at)->not->toBeNull()->and($comment->user->refresh()->photos_trusted_at)->not->toBeNull();
});

test('removing photos deletes the files, keeps the text, and ends the trust', function () {
    $comment = photoComment(isApproved: true);
    $comment->user->forceFill(['photos_trusted_at' => now()])->save();

    $this->delete(route('admin.comments.photos.destroy', $comment))->assertRedirect();

    expect(CommentPhoto::query()->count())->toBe(0)
        ->and($comment->refresh()->body)->toBe('Lihat')
        ->and($comment->user->refresh()->photos_trusted_at)->toBeNull();
    Storage::disk('public')->assertMissing("comment-photos/{$comment->id}.webp");
});

test('members cannot moderate photos', function () {
    $comment = photoComment();
    $this->actingAs(User::factory()->create());

    $this->post(route('admin.comments.photos.approve', $comment))->assertForbidden();
    $this->delete(route('admin.comments.photos.destroy', $comment))->assertForbidden();
});
