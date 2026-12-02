<?php

use App\Enums\SettingGroup;
use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\User;
use App\Repositories\SettingRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

const VALID_OPENAI_KEY = 'sk-proj-abcdefghijklmnopqrstuvwxyz1234';

/**
 * @return array<string, mixed>
 */
function validAiSettings(array $overrides = []): array
{
    return [
        'tts_model' => 'gpt-realtime-2.1-mini',
        'voice_id' => 'marin',
        'voice_en' => 'cedar',
        'voice_ms' => 'marin',
        ...$overrides,
    ];
}

it('redirects guests to the login page', function () {
    $this->get(route('admin.settings.edit', 'general'))->assertRedirect(route('login'));
    $this->post(route('admin.settings.update', 'general'), ['site_name' => 'Baru'])->assertRedirect(route('login'));
});

it('forbids regular users from viewing or changing settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.settings.edit', 'general'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.settings.update', 'general'), ['site_name' => 'Diretas'])->assertForbidden();

    expect(Setting::count())->toBe(0);
});

it('renders every settings group for admins', function (string $group) {
    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit', $group));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/site-settings')
        ->where('group', $group)
        ->has('settings'));
})->with(array_column(SettingGroup::cases(), 'value'));

it('returns not found for an unknown settings group', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.settings.edit', 'unknown'))
        ->assertNotFound();
});

it('saves general settings and shares the site name', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.settings.update', 'general'), [
        'site_name' => 'Readora Baru',
    ])->assertRedirect(route('admin.settings.edit', 'general'));

    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('name', 'Readora Baru'));
});

it('saves the contact email and WhatsApp number in their own group', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.settings.update', 'contact'), [
        'email' => 'halo@readora.id',
        'whatsapp' => '+6281234567890',
    ])->assertRedirect(route('admin.settings.edit', 'contact'));

    expect(app(SettingRepository::class)->group(SettingGroup::Contact))
        ->toBe(['email' => 'halo@readora.id', 'whatsapp' => '+6281234567890']);
});

it('rejects a contact email or WhatsApp number in the wrong format', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.settings.update', 'contact'), [
        'email' => 'bukan-email',
        'whatsapp' => '0812-ABC',
    ])->assertSessionHasErrors(['email', 'whatsapp']);
});

it('stores a new logo, removes the previous one, and shares its url', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('admin.settings.update', 'branding'), [
        'logo' => UploadedFile::fake()->image('first.png'),
    ]);
    $firstPath = app(SettingRepository::class)->group(SettingGroup::Branding)['logo'];

    $this->actingAs($admin)->post(route('admin.settings.update', 'branding'), [
        'logo' => UploadedFile::fake()->image('second.png'),
    ]);

    $secondPath = app(SettingRepository::class)->group(SettingGroup::Branding)['logo'];
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($secondPath);
    $this->actingAs($admin)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('site.logo_url', Storage::disk('public')->url($secondPath)));
});

it('keeps the logo when saving without a file and deletes it on request', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('admin.settings.update', 'branding'), [
        'logo' => UploadedFile::fake()->image('logo.png'),
    ]);
    $path = app(SettingRepository::class)->group(SettingGroup::Branding)['logo'];

    $this->actingAs($admin)->post(route('admin.settings.update', 'branding'), []);
    Storage::disk('public')->assertExists($path);

    $this->actingAs($admin)->post(route('admin.settings.update', 'branding'), ['remove_logo' => '1']);

    Storage::disk('public')->assertMissing($path);
    expect(app(SettingRepository::class)->group(SettingGroup::Branding)['logo'])->toBeNull();
});

it('rejects active or oversized branding uploads', function (string $field, Closure $file) {
    Storage::fake('public');

    $response = $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.settings.update', 'branding'), [$field => $file()]);

    $response->assertSessionHasErrors($field);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'svg logo' => ['logo', fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
    'html as png' => ['logo', function () {
        $path = tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($path, '<!DOCTYPE html><html><script>alert(1)</script></html>');

        return new UploadedFile($path, 'logo.png', 'image/png', null, true);
    }],
    'large logo' => ['logo', fn () => UploadedFile::fake()->image('logo.png')->size(2049)],
    'large favicon' => ['favicon', fn () => UploadedFile::fake()->image('favicon.png')->size(513)],
]);

it('reads the OpenAI key from the environment and never sends it to the browser', function () {
    config(['services.openai.key' => VALID_OPENAI_KEY]);

    expect(app(SettingRepository::class)->openAiApiKey())->toBe(VALID_OPENAI_KEY);

    $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit', 'ai'));
    $response->assertDontSee(VALID_OPENAI_KEY, false);
    $response->assertInertia(fn (Assert $page) => $page
        ->missing('settings.openai_api_key')
        ->where('settings.has_openai_api_key', true)
        ->where('settings.openai_api_key_hint', '1234'));
});

it('treats a blank environment key as missing', function (?string $key) {
    config(['services.openai.key' => $key]);

    expect(app(SettingRepository::class)->openAiApiKey())->toBeNull();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.settings.edit', 'ai'))
        ->assertInertia(fn (Assert $page) => $page->where('settings.has_openai_api_key', false)->where('settings.openai_api_key_hint', null));
})->with(['null' => [null], 'empty' => [''], 'spaces' => ['   ']]);

it('ignores an OpenAI key submitted through the settings form', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.settings.update', 'ai'), validAiSettings(['openai_api_key' => VALID_OPENAI_KEY]))
        ->assertSessionHasNoErrors();

    expect(Setting::query()->where('key', 'openai_api_key')->exists())->toBeFalse()
        ->and(app(SettingRepository::class)->openAiApiKey())->toBeNull();
});

it('requires the environment key before AI features can be enabled', function (string $feature) {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.settings.update', 'ai'), validAiSettings([$feature => '1']))
        ->assertSessionHasErrors(['openai_api_key' => 'Isi OPENAI_API_KEY di file .env untuk mengaktifkan fitur AI.']);

    config(['services.openai.key' => VALID_OPENAI_KEY]);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.settings.update', 'ai'), validAiSettings([$feature => '1']))
        ->assertSessionHasNoErrors();
})->with(['voice_enabled', 'assistant_enabled']);

it('rejects OpenAI speech models that are being shut down', function (string $model) {
    $response = $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.settings.update', 'ai'), validAiSettings(['tts_model' => $model]));

    $response->assertSessionHasErrors('tts_model');
})->with(['tts-1', 'tts-1-hd', 'gpt-4o-mini-tts', 'gpt-4o-mini-tts-2025-12-15']);

it('normalizes summary durations and active languages', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.settings.update', 'content'), [
        'languages' => ['id', 'ms'],
        'default_locale' => 'ms',
        'summary_durations' => '10, 3,5, 3',
        'words_per_minute' => '140',
    ])->assertSessionHasNoErrors();

    expect(app(SettingRepository::class)->group(SettingGroup::Content))
        ->languages->toBe(['id', 'ms'])
        ->default_locale->toBe('ms')
        ->summary_durations->toBe([3, 5, 10])
        ->words_per_minute->toBe(140);
});

it('rejects invalid content settings', function (array $overrides, string $errorField) {
    $response = $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.settings.update', 'content'), [
            'languages' => ['id', 'en'],
            'default_locale' => 'id',
            'summary_durations' => '3, 5, 10',
            'words_per_minute' => '150',
            ...$overrides,
        ]);

    $response->assertSessionHasErrors($errorField);
})->with([
    'default locale not active' => [['default_locale' => 'ms'], 'default_locale'],
    'unknown language' => [['languages' => ['id', 'fr']], 'languages.1'],
    'no language' => [['languages' => []], 'languages'],
    'zero duration' => [['summary_durations' => '0, 5'], 'summary_durations'],
    'duration too long' => [['summary_durations' => '121'], 'summary_durations'],
    'malformed durations' => [['summary_durations' => '3 menit'], 'summary_durations'],
]);

it('does not let a user set their role through profile update', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Nama Baru',
        'email' => $user->email,
        'role' => 'admin',
    ]);

    expect($user->refresh()->role)->toBe(UserRole::User);
});

it('promotes a registered user to a verified admin from the console', function () {
    $user = User::factory()->unverified()->create();

    $this->artisan('readora:make-admin', ['email' => $user->email])->assertSuccessful();

    $user->refresh();
    expect($user->isAdmin())->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
    $this->actingAs($user)->get(route('admin.settings.edit', 'general'))->assertOk();
});

it('fails to promote an unknown email', function () {
    $this->artisan('readora:make-admin', ['email' => 'tidak-ada@readora.test'])->assertFailed();
});

it('saves the default writing style and house rules for ai summaries', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.settings.update', 'ai'), validAiSettings(['writing_style' => 'semi_formal', 'writing_guidelines' => 'Pakai contoh sehari-hari.']))
        ->assertSessionHasNoErrors();

    expect(app(SettingRepository::class)->group(SettingGroup::Ai))
        ->writing_style->toBe('semi_formal')
        ->writing_guidelines->toBe('Pakai contoh sehari-hari.');

    $this->post(route('admin.settings.update', 'ai'), validAiSettings(['writing_style' => 'puitis']))->assertSessionHasErrors('writing_style');
});

it('turns on every ai feature with the environment key alone', function (?string $key, bool $available) {
    config(['services.openai.key' => $key]);
    app(SettingRepository::class)->save(SettingGroup::Ai, ['voice_enabled' => false, 'assistant_enabled' => false]);

    $settings = app(SettingRepository::class);

    expect($settings->isVoiceConfigured())->toBe($available)
        ->and($settings->isAssistantConfigured())->toBe($available);
})->with([
    'with a key' => ['sk-test-key-for-fake-http-only', true],
    'without a key' => [null, false],
]);

it('saves the store links and shares them with the website and the app', function () {
    $admin = User::factory()->admin()->create();
    config(['readora.app.ios.store_url' => 'https://apps.apple.com/id/app/lama/id1']);

    $this->actingAs($admin)->post(route('admin.settings.update', 'apps'), [
        'google_play_url' => 'https://play.google.com/store/apps/details?id=id.readora.app',
        'app_store_url' => '',
    ])->assertRedirect(route('admin.settings.edit', 'apps'));

    expect(app(SettingRepository::class)->storeUrls())->toBe([
        'android' => 'https://play.google.com/store/apps/details?id=id.readora.app',
        'ios' => 'https://apps.apple.com/id/app/lama/id1',
    ]);

    $this->getJson(route('api.v1.settings'))
        ->assertJsonPath('data.app.android.store_url', 'https://play.google.com/store/apps/details?id=id.readora.app');
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('footer.stores.android', 'https://play.google.com/store/apps/details?id=id.readora.app'));
});

it('only accepts store links from Google Play and the App Store', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.settings.update', 'apps'), [
        'google_play_url' => 'https://contoh.com/readora.apk',
        'app_store_url' => 'http://apps.apple.com/id/app/readora/id1',
    ])->assertSessionHasErrors(['google_play_url', 'app_store_url']);
});
