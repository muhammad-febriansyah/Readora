<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Books\SyncLocalizedFieldsAction;
use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveContentPageRequest;
use App\Models\ContentPage;
use App\Models\ContentPageTranslation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ContentPageController extends Controller
{
    use ValidatesListFilters;

    /**
     * List blog posts or static pages.
     */
    public function index(Request $request, ContentPageType $type): Response
    {
        $filters = $this->listFilters($request, ['slug', 'published_at', 'updated_at']);

        $pages = ContentPage::query()
            ->where('type', $type)
            ->with('translations:id,content_page_id,locale,title')
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query->whereLike('slug', $pattern)->orWhereRelation('translations', 'title', 'like', $pattern));
            })
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest('updated_at')->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (ContentPage $page): array => [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->translations->first()->title ?? $page->slug,
                'locales' => $page->translations->map(fn (ContentPageTranslation $translation): string => $translation->locale->value)->values(),
                'is_published' => $page->is_published,
                'is_required' => $page->isRequired(),
                'updated_at' => $page->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/content/index', [
            'type' => ['value' => $type->value, 'label' => $type->label()],
            'pages' => $pages,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
        ]);
    }

    /**
     * Show the form for creating content.
     */
    public function create(ContentPageType $type): Response
    {
        return Inertia::render('admin/content/form', [
            'type' => ['value' => $type->value, 'label' => $type->label()],
            'page' => null,
            'locales' => $this->localeOptions(),
        ]);
    }

    /**
     * Store new content.
     */
    public function store(SaveContentPageRequest $request, ContentPageType $type, SyncLocalizedFieldsAction $syncTranslations): RedirectResponse
    {
        $page = new ContentPage(['type' => $type]);
        $this->save($page, $request->validated(), $syncTranslations);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$type->label()} dibuat."]);

        return to_route('admin.content.edit', [$type, $page]);
    }

    /**
     * Show the form for editing content.
     */
    public function edit(ContentPageType $type, ContentPage $contentPage): Response
    {
        abort_unless($contentPage->type === $type, 404);

        $contentPage->load('translations:id,content_page_id,locale,title,excerpt,body');

        return Inertia::render('admin/content/form', [
            'type' => ['value' => $type->value, 'label' => $type->label()],
            'page' => [
                'id' => $contentPage->id,
                'slug' => $contentPage->slug,
                'cover_url' => $contentPage->cover_url,
                'is_published' => $contentPage->is_published,
                'is_required' => $contentPage->isRequired(),
                'translations' => (object) $contentPage->translations->mapWithKeys(fn (ContentPageTranslation $translation): array => [
                    $translation->locale->value => ['title' => $translation->title, 'excerpt' => $translation->excerpt, 'body' => $translation->body],
                ])->all(),
            ],
            'locales' => $this->localeOptions(),
        ]);
    }

    /**
     * Update content.
     */
    public function update(SaveContentPageRequest $request, ContentPageType $type, ContentPage $contentPage, SyncLocalizedFieldsAction $syncTranslations): RedirectResponse
    {
        abort_unless($contentPage->type === $type, 404);

        $this->save($contentPage, $request->validated(), $syncTranslations);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$type->label()} disimpan."]);

        return to_route('admin.content.edit', [$type, $contentPage]);
    }

    /**
     * Delete content, except the required legal pages.
     */
    public function destroy(ContentPageType $type, ContentPage $contentPage): RedirectResponse
    {
        abort_unless($contentPage->type === $type, 404);

        if ($contentPage->isRequired()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Halaman legal tidak bisa dihapus.']);

            return back();
        }

        $coverPath = $contentPage->cover_image_path;
        $contentPage->delete();

        if ($coverPath !== null) {
            Storage::disk('public')->delete($coverPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$type->label()} dihapus."]);

        return to_route('admin.content.index', $type);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function save(ContentPage $page, array $validated, SyncLocalizedFieldsAction $syncTranslations): void
    {
        $previousCover = $page->cover_image_path;
        $upload = $validated['cover'] ?? null;
        $coverPath = match (true) {
            $upload instanceof UploadedFile => $upload->store('content-covers', 'public') ?: $previousCover,
            $validated['remove_cover'] => null,
            default => $previousCover,
        };

        DB::transaction(function () use ($page, $validated, $coverPath, $syncTranslations): void {
            $page->fill([
                'slug' => $validated['slug'],
                'cover_image_path' => $coverPath,
                'is_published' => $validated['is_published'],
                'published_at' => $validated['is_published'] ? ($page->published_at ?? now()) : null,
            ])->save();

            $syncTranslations->handle($page->translations(), $validated['translations'], ['title', 'excerpt', 'body']);
        });

        if ($previousCover !== null && $previousCover !== $coverPath) {
            Storage::disk('public')->delete($previousCover);
        }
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
