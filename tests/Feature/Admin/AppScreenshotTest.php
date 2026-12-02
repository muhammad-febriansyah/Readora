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
            'title' => 'Dengarkan di mana saja',
            'caption' => 'Pemutar audio melanjutkan dari bab terakhir.',
            'image' => UploadedFile::fake()->image('player.png', 1080, 2340),
            'is_active' => '1',
            'sort_order' => 2,
        ])
        ->assertRedirect();

    $screenshot = AppScreenshot::query()->sole();
    expect($screenshot->title)->toBe('Dengarkan di mana saja')
        ->and($screenshot->sort_order)->toBe(2)
        ->and($screenshot->is_active)->toBeTrue();
    Storage::disk('public')->assertExists($screenshot->image_path);
});

test('a new screenshot needs an image that is big enough', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.app-screenshots.store'), ['title' => 'Tanpa gambar'])->assertSessionHasErrors('image');
    $this->actingAs($admin)->post(route('admin.app-screenshots.store'), [
        'title' => 'Kekecilan',
        'image' => UploadedFile::fake()->image('kecil.png', 120, 200),
    ])->assertSessionHasErrors(['image' => 'Gambar terlalu kecil. Pakai screenshot asli dari HP, minimal 300 × 500 piksel.']);

    expect(AppScreenshot::query()->count())->toBe(0);
});

test('replacing or deleting a screenshot removes the old image', function () {
    $admin = User::factory()->admin()->create();
    Storage::disk('public')->put('app-screenshots/lama.png', 'x');
    $screenshot = AppScreenshot::factory()->create(['image_path' => 'app-screenshots/lama.png']);

    $this->actingAs($admin)->put(route('admin.app-screenshots.update', $screenshot), [
        'title' => 'Baru',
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
    AppScreenshot::factory()->create(['title' => 'Kedua', 'sort_order' => 2]);
    AppScreenshot::factory()->create(['title' => 'Pertama', 'sort_order' => 1]);
    AppScreenshot::factory()->create(['title' => 'Disembunyikan', 'is_active' => false]);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('screenshots', 2)
        ->where('screenshots.0.title', 'Pertama')
        ->where('screenshots.1.title', 'Kedua')
        ->missing('screenshots.0.image_path'));
});
