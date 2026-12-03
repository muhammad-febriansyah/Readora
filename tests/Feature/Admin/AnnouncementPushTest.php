<?php

use App\Jobs\SendAnnouncementPush;
use App\Models\Announcement;
use App\Models\User;
use App\Services\Push\FcmClient;
use App\Services\Push\PushException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A service account file with a throwaway key, like the one Firebase hands out.
 */
function fakeFirebaseCredentials(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);
    $path = tempnam(sys_get_temp_dir(), 'fcm');
    file_put_contents($path, json_encode([
        'type' => 'service_account',
        'project_id' => 'readora-test',
        'client_email' => 'push@readora-test.iam.gserviceaccount.com',
        'private_key' => $privateKey,
        'token_uri' => 'https://oauth2.googleapis.com/token',
    ]));

    config(['services.fcm.credentials' => $path]);
}

function announcementPayload(array $overrides = []): array
{
    return ['title' => ['id' => 'Buku baru', 'en' => 'New book'], 'body' => ['id' => 'Ada ringkasan baru.', 'en' => 'A new summary is out.'], ...$overrides];
}

test('an announcement goes out as a push when asked and firebase is set up', function () {
    Queue::fake();
    fakeFirebaseCredentials();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.announcements.index'))->assertInertia(fn (Assert $page) => $page->where('pushReady', true));
    $this->post(route('admin.announcements.store'), announcementPayload(['send_push' => '1']))->assertRedirect(route('admin.announcements.index'));

    Queue::assertPushed(SendAnnouncementPush::class, fn (SendAnnouncementPush $job): bool => $job->announcement->is(Announcement::query()->firstOrFail()));
});

test('without the checkbox or without firebase no push is queued', function () {
    Queue::fake();
    config(['services.fcm.credentials' => null]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.announcements.index'))->assertInertia(fn (Assert $page) => $page->where('pushReady', false));
    $this->post(route('admin.announcements.store'), announcementPayload(['send_push' => '1']))->assertRedirect();
    $this->post(route('admin.announcements.store'), announcementPayload())->assertRedirect();

    Queue::assertNothingPushed();
    expect(Announcement::query()->count())->toBe(2);
});

test('the push reaches each language topic in its own language', function () {
    fakeFirebaseCredentials();
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'google-token', 'expires_in' => 3600]),
        'fcm.googleapis.com/*' => Http::response(['name' => 'projects/readora-test/messages/1']),
    ]);
    $announcement = Announcement::query()->create([
        'title' => ['id' => 'Buku baru', 'en' => 'New book'],
        'body' => ['id' => 'Ada ringkasan baru.', 'en' => 'A new summary is out.'],
        'link_url' => 'https://readora.id/blog/baru',
        'published_at' => now(),
    ]);

    (new SendAnnouncementPush($announcement))->handle(app(FcmClient::class));

    $messages = collect(Http::recorded())
        ->map(fn (array $pair): Request => $pair[0])
        ->filter(fn (Request $request): bool => str_contains($request->url(), 'fcm.googleapis.com'))
        ->values();

    expect($messages)->toHaveCount(3)
        ->and($messages[0]->url())->toBe('https://fcm.googleapis.com/v1/projects/readora-test/messages:send')
        ->and($messages[0]->header('Authorization')[0])->toBe('Bearer google-token')
        ->and($messages->map(fn (Request $request): array => [$request['message']['topic'], $request['message']['notification']['title']])->all())->toBe([
            ['announcements-id', 'Buku baru'],
            ['announcements-en', 'New book'],
            // Malay is empty, so it falls back to the first filled language.
            ['announcements-ms', 'Buku baru'],
        ])
        ->and((array) $messages[0]['message']['data'])->toBe(['type' => 'announcement', 'announcement_id' => (string) $announcement->id, 'link' => 'https://readora.id/blog/baru']);
    Http::assertSentCount(4);
});

test('a refused push fails the job so it is tried again', function () {
    fakeFirebaseCredentials();
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'google-token', 'expires_in' => 3600]),
        'fcm.googleapis.com/*' => Http::response(['error' => ['status' => 'UNAUTHENTICATED']], 401),
    ]);

    $announcement = Announcement::query()->create(['title' => ['id' => 'Info'], 'body' => ['id' => 'Isi'], 'published_at' => now()]);

    (new SendAnnouncementPush($announcement))->handle(app(FcmClient::class));
})->throws(PushException::class);
