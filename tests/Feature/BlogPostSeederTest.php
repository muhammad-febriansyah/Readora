<?php

use App\Enums\ContentPageType;
use App\Models\ContentPage;
use Database\Seeders\BlogPostSeeder;
use Illuminate\Support\Facades\Storage;

test('the blog seeder adds fifteen published posts in every language with covers and keeps their views when run again', function () {
    Storage::fake('public');

    $this->seed(BlogPostSeeder::class);

    $posts = ContentPage::query()->where('type', ContentPageType::Blog)->with('translations')->get();
    expect($posts)->toHaveCount(15)
        ->and($posts->every(fn (ContentPage $post): bool => $post->is_published && $post->translations->pluck('locale.value')->sort()->values()->all() === ['en', 'id', 'ms']))->toBeTrue();
    $posts->each(fn (ContentPage $post) => Storage::disk('public')->assertExists($post->cover_image_path));

    $post = $posts->first();
    $post->forceFill(['views_count' => 5000])->save();

    $this->seed(BlogPostSeeder::class);

    expect(ContentPage::query()->where('type', ContentPageType::Blog)->count())->toBe(15)
        ->and($post->fresh()->views_count)->toBe(5000);
});
