<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentLocale;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    use ValidatesListFilters;

    /**
     * List banners.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['sort_order', 'placement', 'ends_at']);

        $banners = Banner::query()
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('title', $this->likePattern($search)))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('placement')->orderBy('sort_order'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Banner $banner): array => $this->bannerData($banner));

        return Inertia::render('admin/banners/index', ['banners' => $banners, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Show the form for creating a banner.
     */
    public function create(): Response
    {
        return Inertia::render('admin/banners/form', ['banner' => null, 'locales' => $this->localeOptions(), 'placements' => Banner::PLACEMENTS]);
    }

    /**
     * Store a banner.
     */
    public function store(Request $request): RedirectResponse
    {
        $banner = new Banner;
        $this->save($banner, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banner dibuat.']);

        return to_route('admin.banners.edit', $banner);
    }

    /**
     * Show the form for editing a banner.
     */
    public function edit(Banner $banner): Response
    {
        return Inertia::render('admin/banners/form', ['banner' => $this->bannerData($banner), 'locales' => $this->localeOptions(), 'placements' => Banner::PLACEMENTS]);
    }

    /**
     * Update a banner.
     */
    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $this->save($banner, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banner disimpan.']);

        return to_route('admin.banners.edit', $banner);
    }

    /**
     * Delete a banner.
     */
    public function destroy(Banner $banner): RedirectResponse
    {
        $imagePath = $banner->image_path;
        $banner->delete();

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banner dihapus.']);

        return to_route('admin.banners.index');
    }

    private function save(Banner $banner, Request $request): void
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $validated = $request->validate([
            'placement' => ['required', Rule::in(Banner::PLACEMENTS)],
            'title' => ['required', 'array:'.implode(',', ContentLocale::values())],
            'title.*' => ['nullable', 'required_with:body.*', 'string', 'max:120'],
            'title.id' => ['required_without_all:title.en,title.ms', 'nullable', 'string', 'max:120'],
            'body' => ['nullable', 'array:'.implode(',', ContentLocale::values())],
            'body.*' => ['nullable', 'string', 'max:300'],
            'image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'link_url' => ['nullable', 'url:https', 'max:500'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['title.id.required_without_all' => 'Isi judul banner minimal dalam satu bahasa.'], ['title.*' => 'judul', 'title.id' => 'judul', 'body.*' => 'teks', 'link_url' => 'tautan', 'ends_at' => 'tanggal berakhir']);

        $previousImage = $banner->image_path;
        $upload = $validated['image'] ?? null;
        $imagePath = $upload instanceof UploadedFile ? ($upload->store('banners', 'public') ?: $previousImage) : $previousImage;

        $banner->fill([
            'placement' => $validated['placement'],
            'title' => array_filter($validated['title']),
            'body' => array_filter($validated['body'] ?? []),
            'image_path' => $imagePath,
            'link_url' => $validated['link_url'] ?? null,
            'is_active' => $validated['is_active'],
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ])->save();

        if ($previousImage !== null && $previousImage !== $imagePath) {
            Storage::disk('public')->delete($previousImage);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function bannerData(Banner $banner): array
    {
        return [
            'id' => $banner->id,
            'placement' => $banner->placement,
            'title' => (object) $banner->title,
            'body' => (object) ($banner->body ?? []),
            'display_title' => collect($banner->title)->filter()->first(),
            'image_url' => $banner->image_url,
            'link_url' => $banner->link_url,
            'is_active' => $banner->is_active,
            'starts_at' => $banner->starts_at?->format('Y-m-d\TH:i'),
            'ends_at' => $banner->ends_at?->format('Y-m-d\TH:i'),
            'sort_order' => $banner->sort_order,
        ];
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
