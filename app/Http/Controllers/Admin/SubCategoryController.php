<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\SyncLocalizedFieldsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveSubCategoryRequest;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SubCategoryController extends Controller
{
    /**
     * Store a new sub category.
     */
    public function store(SaveSubCategoryRequest $request, Category $category, SyncLocalizedFieldsAction $syncTranslations): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($category, $validated, $syncTranslations): void {
            $subCategory = $category->subCategories()->create(['name' => $validated['name']]);
            $syncTranslations->handle($subCategory->translations(), $validated['translations'] ?? [], ['name', 'description']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Subkategori dibuat.']);

        return to_route('admin.categories.edit', $category);
    }

    /**
     * Update a sub category.
     */
    public function update(SaveSubCategoryRequest $request, Category $category, SubCategory $subCategory, SyncLocalizedFieldsAction $syncTranslations): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($subCategory, $validated, $syncTranslations): void {
            $subCategory->update(['name' => $validated['name']]);
            $syncTranslations->handle($subCategory->translations(), $validated['translations'] ?? [], ['name', 'description']);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Subkategori disimpan.']);

        return to_route('admin.categories.edit', $category);
    }

    /**
     * Delete a sub category that no book uses.
     */
    public function destroy(Category $category, SubCategory $subCategory): RedirectResponse
    {
        if ($subCategory->books()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Subkategori masih dipakai buku, pindahkan bukunya dulu.']);

            return to_route('admin.categories.edit', $category);
        }

        $subCategory->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Subkategori dihapus.']);

        return to_route('admin.categories.edit', $category);
    }
}
