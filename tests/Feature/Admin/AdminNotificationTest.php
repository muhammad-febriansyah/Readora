<?php

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Models\Book;
use App\Models\Summary;
use App\Models\SummaryAudio;
use App\Models\SummaryTranslation;
use App\Models\User;
use App\Repositories\SettingRepository;
use Illuminate\Support\Facades\Crypt;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

function audioAlert(AudioStatus $status, string $bookTitle): SummaryAudio
{
    $book = Book::factory()->create(['title' => $bookTitle]);
    $summary = Summary::factory()->for($book)->create(['duration_minutes' => 5]);
    $translation = SummaryTranslation::factory()->for($summary)->create(['locale' => ContentLocale::English]);

    return SummaryAudio::factory()->for($translation, 'translation')->create(['status' => $status]);
}

/**
 * @return list<array<string, mixed>>
 */
function loadNotifications(TestCase $testCase, User $user): array
{
    $version = $testCase->actingAs($user)->get(route('dashboard'))->viewData('page')['version'];

    return $testCase
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $version,
            'X-Inertia-Partial-Component' => 'dashboard',
            'X-Inertia-Partial-Data' => 'notifications',
        ])
        ->get(route('dashboard'))
        ->assertOk()
        ->json('props.notifications');
}

test('admins get a count on every page and load notification items only on demand', function () {
    $failedAudio = audioAlert(AudioStatus::Failed, 'Buku Gagal');
    audioAlert(AudioStatus::Stale, 'Buku Usang');
    SummaryAudio::factory()->ready()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notificationCount', 3)
            ->missing('notifications'));

    $notifications = collect(loadNotifications($this, $admin))->keyBy('type');

    expect($notifications)->toHaveCount(3)
        ->and($notifications['setup']['url'])->toBe('/admin/settings/ai')
        ->and($notifications['voice_stale']['title'])->toBe('Buku Usang')
        ->and($notifications['voice_failed']['title'])->toBe('Buku Gagal')
        ->and($notifications['voice_failed']['url'])->toBe(route('admin.books.summaries.translations.edit', [
            $failedAudio->translation->summary->book,
            $failedAudio->translation->summary,
            ContentLocale::English,
        ], false));
});

test('the setup notification disappears once voice is configured', function () {
    app(SettingRepository::class)->save(SettingGroup::Ai, [
        'voice_enabled' => true,
        'openai_api_key' => Crypt::encryptString('sk-test-notification'),
    ]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('notificationCount', 0));

    expect(loadNotifications($this, $admin))->toBe([]);
});

test('regular users never receive admin notifications', function () {
    audioAlert(AudioStatus::Failed, 'Buku Rahasia');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('notificationCount', 0));

    expect(loadNotifications($this, $user))->toBe([]);
});
