<?php

use App\Models\Book;
use App\Models\SearchLog;
use Illuminate\Support\Facades\File;

test('messages and validation errors follow the language of the app', function (string $language, string $message, string $validation) {
    $this->withHeader('Accept-Language', $language)
        ->postJson(route('api.v1.auth.login'), ['email' => 'nobody@readora.test', 'password' => 'wrong-password', 'device_name' => 'Test'])
        ->assertJsonPath('errors.email.0', $message);

    $this->withHeader('Accept-Language', $language)
        ->postJson(route('api.v1.auth.login'))
        ->assertJsonPath('errors.email.0', $validation);
})->with([
    'Indonesian' => ['id', 'Email atau kata sandi salah.', 'Kolom email wajib diisi.'],
    'English' => ['en', 'The email or password is incorrect.', 'The email field is required.'],
    'Malay' => ['ms', 'E-mel atau kata laluan salah.', 'Medan e-mel wajib diisi.'],
]);

test('an unsupported language gets the site default', function () {
    $this->withHeader('Accept-Language', 'ja')
        ->postJson(route('api.v1.auth.login'))
        ->assertJsonPath('errors.email.0', 'Kolom email wajib diisi.');
});

test('every API message is translated to English and Malay', function (string $locale) {
    $translations = File::json(lang_path("{$locale}.json"));
    $sources = [...File::allFiles(app_path('Http/Controllers/Api')), ...File::allFiles(app_path('Concerns')), new SplFileInfo(app_path('Actions/Payments/CheckoutAction.php'))];
    $messages = collect($sources)->flatMap(function (SplFileInfo $file): array {
        preg_match_all("/__\\('([^']+)'\\)/", File::get($file->getPathname()), $matches);

        return $matches[1];
    });

    expect($messages)->not->toBeEmpty()
        ->and($messages->reject(fn (string $message): bool => filled($translations[$message] ?? null))->values()->all())->toBe([]);
})->with(['en', 'ms']);

test('Malay validation covers every Indonesian rule', function () {
    $keys = fn (string $locale): array => array_keys(Arr::dot(require lang_path("{$locale}/validation.php")));

    expect($keys('ms'))->toBe($keys('id'));
});

test('searching while typing is not recorded', function () {
    $this->withHeader('Accept-Language', 'id');
    Book::factory()->create();

    $this->getJson(route('api.v1.books.index', ['search' => 'ato', 'typing' => 1]))->assertOk();
    expect(SearchLog::query()->count())->toBe(0);

    $this->getJson(route('api.v1.books.index', ['search' => 'atomic']))->assertOk();
    expect(SearchLog::query()->pluck('term')->all())->toBe(['atomic']);
});
