<?php

use App\Enums\ContentLocale;
use App\Models\Book;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\SubCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

test('non admins cannot manage categories', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('admin.categories.index'))->assertForbidden();
    $this->post(route('admin.categories.store'), ['name' => 'Bisnis'])->assertForbidden();
});

test('admins can search and sort categories with their counts', function () {
    $business = Category::factory()->create(['name' => 'Bisnis']);
    Category::factory()->create(['name' => 'Sejarah']);
    SubCategory::factory()->for($business)->create();
    Book::factory()->count(2)->create(['category_id' => $business->id]);

    $this->get(route('admin.categories.index', ['search' => 'bis', 'sort' => 'books_count', 'direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/categories/index')
            ->has('categories.data', 1)
            ->where('categories.data.0.name', 'Bisnis')
            ->where('categories.data.0.books_count', 2)
            ->where('categories.data.0.sub_categories_count', 1));
});

test('admins can create a category with translations', function () {
    $this->post(route('admin.categories.store'), [
        'name' => 'Bisnis',
        'translations' => [
            'id' => ['name' => 'Bisnis', 'description' => 'Buku bisnis'],
            'en' => ['name' => 'Business', 'description' => ''],
            'ms' => ['name' => '', 'description' => ''],
        ],
    ])->assertRedirect();

    $category = Category::query()->where('name', 'Bisnis')->firstOrFail();

    expect($category->translations()->pluck('name', 'locale')->all())->toEqual(['en' => 'Business', 'id' => 'Bisnis']);
});

test('clearing a language removes its translation', function () {
    $category = Category::factory()->create(['name' => 'Bisnis']);
    CategoryTranslation::factory()->for($category)->create(['locale' => ContentLocale::English, 'name' => 'Business']);

    $this->put(route('admin.categories.update', $category), [
        'name' => 'Bisnis',
        'translations' => ['en' => ['name' => '', 'description' => '']],
    ])->assertRedirect();

    expect($category->translations()->count())->toBe(0);
});

test('category names must be unique and a description needs a translated name', function () {
    Category::factory()->create(['name' => 'Bisnis']);

    $this->post(route('admin.categories.store'), [
        'name' => 'Bisnis',
        'translations' => ['en' => ['name' => '', 'description' => 'Only description']],
    ])->assertSessionHasErrors(['name', 'translations.en.name']);
});

test('categories used by books cannot be deleted', function () {
    $category = Category::factory()->create();
    Book::factory()->create(['category_id' => $category->id]);

    $this->delete(route('admin.categories.destroy', $category))->assertRedirect();

    expect(Category::query()->whereKey($category->id)->exists())->toBeTrue();
});

test('unused categories can be deleted', function () {
    $category = Category::factory()->create();

    $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.categories.index'));

    expect(Category::query()->whereKey($category->id)->exists())->toBeFalse();
});

test('admins can manage sub categories inside their category', function () {
    $category = Category::factory()->create();

    $this->post(route('admin.categories.sub-categories.store', $category), [
        'name' => 'Strategi',
        'translations' => ['en' => ['name' => 'Strategy', 'description' => '']],
    ])->assertRedirect(route('admin.categories.edit', $category));

    $subCategory = $category->subCategories()->firstOrFail();

    $this->put(route('admin.categories.sub-categories.update', [$category, $subCategory]), ['name' => 'Strategi Bisnis'])
        ->assertRedirect(route('admin.categories.edit', $category));

    expect($subCategory->refresh()->name)->toBe('Strategi Bisnis');

    $this->delete(route('admin.categories.sub-categories.destroy', [$category, $subCategory]))->assertRedirect();

    expect(SubCategory::query()->whereKey($subCategory->id)->exists())->toBeFalse();
});

test('sub categories cannot be changed through another category', function () {
    $category = Category::factory()->create();
    $otherSubCategory = SubCategory::factory()->create();

    $this->delete(route('admin.categories.sub-categories.destroy', [$category, $otherSubCategory]))->assertNotFound();

    expect(SubCategory::query()->whereKey($otherSubCategory->id)->exists())->toBeTrue();
});

test('sub categories used by books cannot be deleted', function () {
    $subCategory = SubCategory::factory()->create();
    Book::factory()->create(['category_id' => $subCategory->category_id, 'sub_category_id' => $subCategory->id]);

    $this->delete(route('admin.categories.sub-categories.destroy', [$subCategory->category_id, $subCategory]))->assertRedirect();

    expect(SubCategory::query()->whereKey($subCategory->id)->exists())->toBeTrue();
});
