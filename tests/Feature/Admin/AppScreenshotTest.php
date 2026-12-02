<?php

use App\Models\AppScreenshot;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Storage::fake('public'));

test('admins add a screenshot with its image', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.app-screenshots.store'), [
            'title' => ['id' => 'Dengarkan di mana saja', 'en' => 'Listen anywhere', 'ms' => ''],
            'caption' => ['id' => 'Pemutar audio melanjutkan dari bab terakhir.'],
            'image' => UploadedFile::fake()->image('player.png', 1080, 2340),
            'is_active' => '1',
            'sort_order' => 2,
        ])
        ->assertRedirect();

    $screenshot = AppScreenshot::query()->sole();
    expect($screenshot->title)->toBe(['id' => 'Dengarkan di mana saja', 'en' => 'Listen anywhere'])
        ->and($screenshot->caption)->toBe(['id' => 'Pemutar audio melanjutkan dari bab terakhir.'])
        ->and($screenshot->sort_order)->toBe(2)
        ->and($screenshot->is_active)->toBeTrue();
    Storage::disk('public')->assertExists($screenshot->image_path);
});

test('a new screenshot needs an image that is big enough', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.app-screenshots.store'), ['title' => ['id' => 'Tanpa gambar']])->assertSessionHasErrors('image');
    $this->actingAs($admin)->post(route('admin.app-screenshots.store'), [
        'title' => ['id' => 'Kekecilan'],
        'image' => UploadedFile::fake()->image('kecil.png', 120, 200),
    ])->assertSessionHasErrors(['image' => 'Gambar terlalu kecil. Pakai screenshot asli dari HP, minimal 300 × 500 piksel.']);

    expect(AppScreenshot::query()->count())->toBe(0);
});

test('replacing or deleting a screenshot removes the old image', function () {
    $admin = User::factory()->admin()->create();
    Storage::disk('public')->put('app-screenshots/lama.png', 'x');
    $screenshot = AppScreenshot::factory()->create(['image_path' => 'app-screenshots/lama.png']);

    $this->actingAs($admin)->put(route('admin.app-screenshots.update', $screenshot), [
        'title' => ['id' => 'Baru'],
        'image' => UploadedFile::fake()->image('baru.png', 1080, 2340),
    ])->assertRedirect();

    Storage::disk('public')->assertMissing('app-screenshots/lama.png');
    $newPath = $screenshot->fresh()->image_path;
    Storage::disk('public')->assertExists($newPath);

    $this->actingAs($admin)->delete(route('admin.app-screenshots.destroy', $screenshot))->assertRedirect(route('admin.app-screenshots.index'));

    Storage::disk('public')->assertMissing($newPath);
    expect(AppScreenshot::query()->count())->toBe(0);
});

test('readers cannot manage screenshots', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.app-screenshots.index'))->assertForbidden();
    $this->actingAs(User::factory()->create())->post(route('admin.app-screenshots.store'), ['title' => 'x'])->assertForbidden();
});

test('the landing page shows only active screenshots in their order', function () {
    AppScreenshot::factory()->create(['title' => ['id' => 'Kedua'], 'sort_order' => 2]);
    AppScreenshot::factory()->create(['title' => ['id' => 'Pertama', 'en' => 'First'], 'sort_order' => 1]);
    AppScreenshot::factory()->create(['title' => ['id' => 'Disembunyikan'], 'is_active' => false]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('screenshots', 2)
        ->where('screenshots.0.title', 'Pertama')
        ->where('screenshots.1.title', 'Kedua')
        ->missing('screenshots.0.image_path'));
});

test('the landing page shows screenshot texts in the visitor language, else in Indonesian', function () {
    AppScreenshot::factory()->create(['title' => ['id' => 'Pertama', 'en' => 'First'], 'caption' => ['id' => 'Keterangan'], 'sort_order' => 1]);
    AppScreenshot::factory()->create(['title' => ['id' => 'Kedua'], 'caption' => null, 'sort_order' => 2]);

    $this->get(route('home', ['locale' => 'en']))->assertInertia(fn (Assert $page) => $page
        ->where('screenshots.0.title', 'First')
        ->where('screenshots.0.caption', 'Keterangan')
        ->where('screenshots.1.title', 'Kedua')
        ->where('screenshots.1.caption', null));
});

test('a screenshot needs an Indonesian title', function () {
    $this->actingAs(User::factory()->admin()->create())->post(route('admin.app-screenshots.store'), [
        'title' => ['en' => 'Only English'],
        'image' => UploadedFile::fake()->image('player.png', 1080, 2340),
    ])->assertSessionHasErrors(['title.id' => 'Judul bahasa Indonesia wajib diisi.']);
});
