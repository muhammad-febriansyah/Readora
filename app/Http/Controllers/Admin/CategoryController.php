<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\SyncLocalizedFieldsAction;
use App\Enums\ContentLocale;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\SubCategory;
use App\Models\SubCategoryTranslation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    use ValidatesListFilters;

    /**
     * List categories for admins.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['name', 'sub_categories_count', 'books_count']);

        $categories = Category::query()
            ->select(['id', 'name'])
            ->with('translations:id,category_id,locale')
            ->withCount(['subCategories', 'books'])
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('name', $this->likePattern($search)))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('name'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'locales' => $category->translations->map(fn (CategoryTranslation $translation): string => $translation->locale->value)->values(),
                'sub_categories_count' => (int) $category->getAttribute('sub_categories_count'),
                'books_count' => (int) $category->getAttribute('books_count'),
            ]);

        return Inertia::render('admin/categories/index', [
            'categories' => $categories,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
        ]);
    }

    /**
     * Show the form for creating a category.
     */
    public function create(): Response
    {
        return Inertia::render('admin/categories/create', ['locales' => $this->localeOptions()]);
    }

    /**
     * Store a new category.
     */
    public function store(SaveCategoryRequest $request, SyncLocalizedFieldsAction $syncTranslations): RedirectResponse
    {
        $validated = $request->validated();

        $category = DB::transaction(function () use ($validated, $syncTranslations): Category {
            $category = Category::query()->create(['name' => $validated['name']]);
            $syncTranslations->handle($category->translations(), $validated['translations'] ?? [], ['name', 'description']);

            return $category;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori dibuat.']);

        return to_route('admin.categories.edit', $category);
    }

    /**
     * Show the form for editing a category and its sub categories.
     */
    public function edit(Category $category): Response
    {
        $category->load([
            'translations:id,category_id,locale,name,description',
            'subCategories' => fn ($query) => $query->select(['id', 'category_id', 'name'])->withCount('books')->orderBy('name'),
            'subCategories.translations:id,sub_category_id,locale,name,description',
        ]);

        return Inertia::render('admin/categories/edit', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'translations' => (object) $category->translations->mapWithKeys(fn (CategoryTranslation $translation): array => [
                    $translation->locale->value => ['name' => $translation->name, 'description' => $translation->description],
                ])->all(),
            ],
            'subCategories' => $category->subCategories->map(fn (SubCategory $subCategory): array => [
                'id' => $subCategory->id,
                'name' => $subCategory->name,
                'books_count' => (int) $subCategory->getAttribute('books_count'),
                'translations' => (object) $subCategory->translations->mapWithKeys(fn (SubCategoryTranslation $translation): array => [
                    $translation->locale->value => ['name' => $translation->name, 'description' => $translation->description],
                ])->all(),
            ])->values(),
            'locales' => $this->localeOptions(),
        ]);
    }

    /**
     * Update a category.
     */
    public function update(SaveCategoryRequest $request, Category $category, SyncLocalizedFieldsAction $syncTranslations): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($category, $validated, $syncTranslations): void {
            $category->update(['name' => $validated['name']]);
            $syncTranslations->handle($category->translations(), $validated['translations'] ?? [], ['name', 'description']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori disimpan.']);

        return to_route('admin.categories.edit', $category);
    }

    /**
     * Delete a category that no book uses.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->books()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Kategori masih dipakai buku, pindahkan bukunya dulu.']);

            return back();
        }

        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori dihapus.']);

        return to_route('admin.categories.index');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function localeOptions(): array
    {
        return array_map(
            fn (ContentLocale $locale): array => ['value' => $locale->value, 'label' => $locale->label()],
            ContentLocale::cases(),
        );
    }
}
