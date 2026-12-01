<?php

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withHeader('Accept-Language', 'id'));

/**
 * @return array<string, mixed>
 */
function contentPayload(array $overrides = []): array
{
    return [
        'slug' => '',
        'is_published' => '1',
        'translations' => [
            'id' => ['title' => 'Cara Membaca Cepat', 'excerpt' => 'Tips', 'body' => 'Isi artikel'],
            'en' => ['title' => '', 'excerpt' => '', 'body' => ''],
        ],
        ...$overrides,
    ];
}

test('required legal pages exist as unpublished drafts', function () {
    expect(ContentPage::query()->where('type', ContentPageType::Page)->whereIn('slug', ContentPage::REQUIRED_SLUGS)->where('is_published', false)->count())->toBe(3);
});

test('non admins cannot manage content', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.content.index', 'blog'))->assertForbidden();
});

test('admins can publish a blog post that appears in the api', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.content.store', 'blog'), contentPayload())
        ->assertRedirect();

    $post = ContentPage::query()->where('slug', 'cara-membaca-cepat')->firstOrFail();

    expect($post->published_at)->not->toBeNull()->and($post->translations()->count())->toBe(1);

    $this->getJson(route('api.v1.blog.index'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Cara Membaca Cepat');
    $this->getJson(route('api.v1.blog.show', $post->slug))->assertOk()->assertJsonPath('data.body', 'Isi artikel');
});

test('content lists open for admins', function (string $type) {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.content.index', $type))
        ->assertInertia(fn (Assert $page) => $page->component('admin/content/index')->where('type.value', $type));
})->with(['blog', 'page']);

test('drafts are hidden from the api', function () {
    $post = ContentPage::query()->create(['type' => ContentPageType::Blog, 'slug' => 'draf', 'is_published' => false]);
    ContentPageTranslation::query()->create(['content_page_id' => $post->id, 'locale' => ContentLocale::Indonesian, 'title' => 'Draf', 'body' => 'Isi']);

    $this->getJson(route('api.v1.blog.show', 'draf'))->assertNotFound();
    $this->getJson(route('api.v1.pages.show', 'privacy'))->assertNotFound();
});

test('content cannot be published without any language', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.content.store', 'blog'), contentPayload(['slug' => 'kosong', 'translations' => ['id' => ['title' => '', 'body' => '']]]))
        ->assertSessionHasErrors('translations');
});

test('legal pages cannot be deleted or renamed', function () {
    $privacy = ContentPage::query()->where('slug', 'privacy')->firstOrFail();
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('admin.content.destroy', ['page', $privacy]))->assertRedirect();
    expect(ContentPage::query()->whereKey($privacy->id)->exists())->toBeTrue();

    $this->put(route('admin.content.update', ['page', $privacy]), contentPayload(['slug' => 'privasi']))->assertSessionHasErrors('slug');
});

test('content cannot be opened through the wrong type', function () {
    $privacy = ContentPage::query()->where('slug', 'privacy')->firstOrFail();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.content.edit', ['blog', $privacy]))
        ->assertNotFound();
});

test('expired unpaid orders are closed without touching paid ones', function () {
    $expired = Order::factory()->create(['expires_at' => now()->subHour()]);
    $payment = Payment::factory()->for($expired)->create();
    $open = Order::factory()->create(['expires_at' => now()->addHour()]);
    $paid = Order::factory()->paid()->create(['expires_at' => now()->subHour()]);

    $this->artisan('readora:expire-orders')->assertSuccessful();

    expect($expired->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Expired)
        ->and($open->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($paid->refresh()->status)->toBe(OrderStatus::Paid);
});

test('maintenance commands are scheduled', function () {
    $commands = collect(Schedule::events())->pluck('command')->implode(' ');

    expect($commands)->toContain('readora:expire-orders')->toContain('sanctum:prune-expired');
});

test('the production check fails in a development setup', function () {
    $this->artisan('readora:check-production')->assertFailed();
});

test('blog body html is sanitized before it is stored and served', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.content.store', 'blog'), contentPayload(['translations' => [
            'id' => ['title' => 'Aman', 'excerpt' => '', 'body' => '<h2>Bab 1</h2><p onclick="alert(1)">Isi <strong>tebal</strong></p><script>alert(1)</script>'],
        ]]))
        ->assertRedirect();

    $this->getJson(route('api.v1.blog.show', 'aman'))->assertOk()->assertJsonPath('data.body', '<h2>Bab 1</h2><p>Isi <strong>tebal</strong></p>');
});

test('an empty editor body counts as missing content', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.content.store', 'blog'), contentPayload(['translations' => [
            'id' => ['title' => 'Tanpa Isi', 'excerpt' => '', 'body' => '<p></p>'],
        ]]))
        ->assertSessionHasErrors(['translations.id.body' => 'Kolom isi wajib diisi jika judul ada.']);

    expect(ContentPage::query()->where('slug', 'tanpa-isi')->exists())->toBeFalse();
});

test('admins can upload images for rich text content', function () {
    Storage::fake('public');

    $response = $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.content.images.store'), ['image' => UploadedFile::fake()->image('ilustrasi.png')], ['Accept' => 'application/json'])
        ->assertCreated();

    $path = str($response->json('url'))->after('/storage/')->toString();

    expect($response->json('url'))->toBe(Storage::disk('public')->url($path));
    Storage::disk('public')->assertExists($path);
    expect($path)->toStartWith('content-images/');
});

test('rich text image uploads reject non images', function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->admin()->create())
        ->postJson(route('admin.content.images.store'), ['image' => UploadedFile::fake()->create('skrip.php', 1, 'text/x-php')])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['image' => 'Kolom gambar harus berupa file bertipe: png, jpg, jpeg, webp, gif.']);
});

test('non admins cannot upload rich text images', function () {
    Storage::fake('public');

    $this->actingAs(User::factory()->create())
        ->post(route('admin.content.images.store'), ['image' => UploadedFile::fake()->image('ilustrasi.png')])
        ->assertForbidden();

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('the blog list can be filtered by status', function () {
    foreach (['artikel-terbit' => true, 'artikel-draf' => false] as $slug => $isPublished) {
        ContentPage::query()->create(['type' => ContentPageType::Blog, 'slug' => $slug, 'is_published' => $isPublished]);
    }

    $admin = User::factory()->admin()->create();

    foreach (['published' => 'artikel-terbit', 'draft' => 'artikel-draf'] as $status => $slug) {
        $this->actingAs($admin)
            ->get(route('admin.content.index', ['blog', 'status' => $status]))
            ->assertInertia(fn (Assert $page) => $page->has('pages.data', 1)->where('pages.data.0.slug', $slug)->where('filters.status', $status));
    }
});

test('the detail of a draft returns every language with a sanitized body', function () {
    $post = ContentPage::query()->create(['type' => ContentPageType::Blog, 'slug' => 'detail', 'cover_image_path' => 'content-covers/detail.webp', 'is_published' => false]);
    $post->translations()->create(['locale' => ContentLocale::Indonesian, 'title' => 'Detail', 'excerpt' => 'Ringkas', 'body' => '<p>Tiga kata saja</p><script>alert(1)</script>']);
    $post->translations()->create(['locale' => ContentLocale::English, 'title' => 'Details', 'body' => 'Plain text']);

    $this->actingAs(User::factory()->admin()->create())
        ->getJson(route('admin.content.show', ['blog', $post]))
        ->assertOk()
        ->assertJsonPath('data.slug', 'detail')
        ->assertJsonPath('data.cover_url', Storage::disk('public')->url('content-covers/detail.webp'))
        ->assertJsonPath('data.is_published', false)
        ->assertJsonCount(2, 'data.translations')
        ->assertJsonPath('data.translations.0.excerpt', 'Ringkas')
        ->assertJsonPath('data.translations.0.body', '<p>Tiga kata saja</p>')
        ->assertJsonPath('data.translations.0.word_count', 3)
        ->assertJsonPath('data.translations.1.locale', 'en')
        ->assertJsonPath('data.translations.1.body', '<p>Plain text</p>');
});

test('the detail is hidden from non admins and from the wrong type', function () {
    $privacy = ContentPage::query()->where('slug', 'privacy')->firstOrFail();

    $this->actingAs(User::factory()->create())->getJson(route('admin.content.show', ['page', $privacy]))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->getJson(route('admin.content.show', ['blog', $privacy]))->assertNotFound();
});

test('a blog cover can be uploaded, replaced, and removed', function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('admin.content.store', 'blog'), contentPayload(['cover' => UploadedFile::fake()->image('pertama.png', 1280, 720)]))->assertSessionHasNoErrors();

    $post = ContentPage::query()->where('slug', 'cara-membaca-cepat')->firstOrFail();
    $firstCover = (string) $post->cover_image_path;
    Storage::disk('public')->assertExists($firstCover);

    $this->put(route('admin.content.update', ['blog', $post]), contentPayload(['cover' => UploadedFile::fake()->image('kedua.webp', 1280, 720)]))->assertSessionHasNoErrors();

    $secondCover = (string) $post->refresh()->cover_image_path;
    Storage::disk('public')->assertExists($secondCover)->assertMissing($firstCover);

    $this->put(route('admin.content.update', ['blog', $post]), contentPayload(['remove_cover' => '1']))->assertSessionHasNoErrors();

    expect($post->refresh()->cover_image_path)->toBeNull();
    Storage::disk('public')->assertMissing($secondCover);
});

test('blog covers must be images of at most 2 MB', function (UploadedFile $cover) {
    Storage::fake('public');

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.content.store', 'blog'), contentPayload(['cover' => $cover]))
        ->assertSessionHasErrors('cover');

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'too large' => fn () => UploadedFile::fake()->image('besar.png')->size(2049),
    'not an image' => fn () => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
]);
