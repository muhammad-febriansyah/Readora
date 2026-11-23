<?php

use App\Models\Announcement;
use App\Models\Banner;
use App\Models\Coupon;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('a coupon can expire without a start date', function () {
    $this->post(route('admin.coupons.store'), ['code' => 'TANPAMULAI', 'type' => 'percent', 'value' => 10, 'expires_at' => '2030-01-01T10:00', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    expect(Coupon::query()->where('code', 'TANPAMULAI')->exists())->toBeTrue();
});

test('a coupon cannot expire before it starts', function () {
    $this->post(route('admin.coupons.store'), ['code' => 'TERBALIK', 'type' => 'percent', 'value' => 10, 'starts_at' => '2030-02-01T10:00', 'expires_at' => '2030-01-01T10:00'])
        ->assertSessionHasErrors('expires_at');
});

test('a banner can end without a start date', function () {
    $this->post(route('admin.banners.store'), ['placement' => 'popup', 'title' => ['id' => 'Promo'], 'ends_at' => '2030-01-01T10:00', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    expect(Banner::query()->count())->toBe(1);
});

test('a banner cannot end before it starts', function () {
    $this->post(route('admin.banners.store'), ['placement' => 'popup', 'title' => ['id' => 'Promo'], 'starts_at' => '2030-02-01T10:00', 'ends_at' => '2030-01-01T10:00'])
        ->assertSessionHasErrors('ends_at');
});

test('banner text needs a title in the same language', function () {
    $this->post(route('admin.banners.store'), ['placement' => 'popup', 'title' => ['id' => 'Promo', 'en' => ''], 'body' => ['id' => '', 'en' => 'English only']])
        ->assertSessionHasErrors('title.en');

    expect(Banner::query()->count())->toBe(0);
});

test('an announcement needs title and body in the same language', function (array $title, array $body, string $errorField) {
    $this->post(route('admin.announcements.store'), ['title' => $title, 'body' => $body])
        ->assertSessionHasErrors($errorField);

    expect(Announcement::query()->count())->toBe(0);
})->with([
    'body in another language' => [['id' => 'Judul', 'en' => ''], ['id' => '', 'en' => 'Body'], 'body.id'],
    'extra body without title' => [['id' => 'Judul', 'en' => ''], ['id' => 'Isi', 'en' => 'Body'], 'title.en'],
    'extra title without body' => [['id' => 'Judul', 'en' => 'Title'], ['id' => 'Isi', 'en' => ''], 'body.en'],
]);

test('an announcement can be published in several languages', function () {
    $this->post(route('admin.announcements.store'), ['title' => ['id' => 'Judul', 'en' => 'Title', 'ms' => ''], 'body' => ['id' => 'Isi', 'en' => 'Body', 'ms' => '']])
        ->assertSessionHasNoErrors();

    expect(Announcement::query()->firstOrFail()->title)->toBe(['id' => 'Judul', 'en' => 'Title']);
});
