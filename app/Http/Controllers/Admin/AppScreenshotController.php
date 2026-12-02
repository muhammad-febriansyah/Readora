<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\AppScreenshot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AppScreenshotController extends Controller
{
    use ValidatesListFilters;

    /**
     * List the app screenshots shown on the website.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['sort_order', 'title', 'created_at']);

        $screenshots = AppScreenshot::query()
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query->whereLike('title', $pattern)->orWhereLike('caption', $pattern));
            })
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (AppScreenshot $screenshot): array => $this->screenshotData($screenshot));

        return Inertia::render('admin/app-screenshots/index', ['screenshots' => $screenshots, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Show the form for adding a screenshot.
     */
    public function create(): Response
    {
        return Inertia::render('admin/app-screenshots/form', ['screenshot' => null]);
    }

    /**
     * Store a screenshot.
     */
    public function store(Request $request): RedirectResponse
    {
        $screenshot = new AppScreenshot;
        $this->save($screenshot, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Screenshot ditambahkan.']);

        return to_route('admin.app-screenshots.edit', $screenshot);
    }

    /**
     * Show the form for editing a screenshot.
     */
    public function edit(AppScreenshot $appScreenshot): Response
    {
        return Inertia::render('admin/app-screenshots/form', ['screenshot' => $this->screenshotData($appScreenshot)]);
    }

    /**
     * Update a screenshot.
     */
    public function update(Request $request, AppScreenshot $appScreenshot): RedirectResponse
    {
        $this->save($appScreenshot, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Screenshot disimpan.']);

        return to_route('admin.app-screenshots.edit', $appScreenshot);
    }

    /**
     * Delete a screenshot and its image.
     */
    public function destroy(AppScreenshot $appScreenshot): RedirectResponse
    {
        $imagePath = $appScreenshot->image_path;
        $appScreenshot->delete();
        Storage::disk('public')->delete($imagePath);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Screenshot dihapus.']);

        return to_route('admin.app-screenshots.index');
    }

    private function save(AppScreenshot $screenshot, Request $request): void
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'caption' => ['nullable', 'string', 'max:200'],
            'image' => [$screenshot->exists ? 'nullable' : 'required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072', 'dimensions:min_width=300,min_height=500'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'image.dimensions' => 'Gambar terlalu kecil. Pakai screenshot asli dari HP, minimal 300 × 500 piksel.',
        ], ['title' => 'judul', 'caption' => 'keterangan', 'image' => 'gambar', 'sort_order' => 'urutan']);

        $previousImage = $screenshot->exists ? $screenshot->image_path : null;
        $upload = $validated['image'] ?? null;
        $imagePath = $upload instanceof UploadedFile ? ($upload->store('app-screenshots', 'public') ?: $previousImage) : $previousImage;

        $screenshot->fill([
            'title' => trim($validated['title']),
            'caption' => filled($validated['caption'] ?? null) ? trim($validated['caption']) : null,
            'image_path' => $imagePath,
            'is_active' => $validated['is_active'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ])->save();

        if ($previousImage !== null && $previousImage !== $imagePath) {
            Storage::disk('public')->delete($previousImage);
        }
    }

    /**
     * @return array{id: int, title: string, caption: ?string, image_url: string, is_active: bool, sort_order: int}
     */
    private function screenshotData(AppScreenshot $screenshot): array
    {
        return [
            'id' => $screenshot->id,
            'title' => $screenshot->title,
            'caption' => $screenshot->caption,
            'image_url' => $screenshot->image_url,
            'is_active' => $screenshot->is_active,
            'sort_order' => $screenshot->sort_order,
        ];
    }
}
