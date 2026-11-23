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
use Illuminate\Support\Facades\Schedule;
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
