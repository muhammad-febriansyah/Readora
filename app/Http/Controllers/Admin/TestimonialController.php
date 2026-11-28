<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentLocale;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController extends Controller
{
    use ValidatesListFilters;

    /**
     * List testimonials.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['sort_order', 'name', 'created_at']);

        $testimonials = Testimonial::query()
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query->whereLike('name', $pattern)->orWhereLike('quote', $pattern));
            })
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Testimonial $testimonial): array => $this->testimonialData($testimonial));

        return Inertia::render('admin/testimonials/index', ['testimonials' => $testimonials, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Show the form for creating a testimonial.
     */
    public function create(): Response
    {
        return Inertia::render('admin/testimonials/form', ['testimonial' => null, 'locales' => $this->localeOptions()]);
    }

    /**
     * Store a testimonial.
     */
    public function store(Request $request): RedirectResponse
    {
        $testimonial = new Testimonial;
        $this->save($testimonial, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Testimoni dibuat.']);

        return to_route('admin.testimonials.edit', $testimonial);
    }

    /**
     * Show the form for editing a testimonial.
     */
    public function edit(Testimonial $testimonial): Response
    {
        return Inertia::render('admin/testimonials/form', ['testimonial' => $this->testimonialData($testimonial), 'locales' => $this->localeOptions()]);
    }

    /**
     * Update a testimonial.
     */
    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $this->save($testimonial, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Testimoni disimpan.']);

        return to_route('admin.testimonials.edit', $testimonial);
    }

    /**
     * Delete a testimonial.
     */
    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $avatarPath = $testimonial->avatar_path;
        $testimonial->delete();

        if ($avatarPath !== null) {
            Storage::disk('public')->delete($avatarPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Testimoni dihapus.']);

        return to_route('admin.testimonials.index');
    }

    private function save(Testimonial $testimonial, Request $request): void
    {
        $request->merge(['is_active' => $request->boolean('is_active'), 'remove_avatar' => $request->boolean('remove_avatar')]);

        $locales = implode(',', ContentLocale::values());
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', "array:{$locales}"],
            'role.*' => ['nullable', 'string', 'max:120'],
            'quote' => ['required', "array:{$locales}"],
            'quote.*' => ['nullable', 'string', 'max:600'],
            'quote.id' => ['required_without_all:quote.en,quote.ms', 'nullable', 'string', 'max:600'],
            'avatar' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            'remove_avatar' => ['boolean'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'quote.id.required_without_all' => 'Isi testimoni minimal dalam satu bahasa.',
        ], ['name' => 'nama', 'role.*' => 'peran', 'quote.*' => 'testimoni', 'avatar' => 'foto', 'sort_order' => 'urutan']);

        $previousAvatar = $testimonial->avatar_path;
        $upload = $validated['avatar'] ?? null;
        $avatarPath = match (true) {
            $upload instanceof UploadedFile => $upload->store('testimonials', 'public') ?: $previousAvatar,
            $validated['remove_avatar'] => null,
            default => $previousAvatar,
        };

        $testimonial->fill([
            'name' => trim($validated['name']),
            'role' => array_filter($validated['role'] ?? []) ?: null,
            'quote' => array_filter($validated['quote']),
            'avatar_path' => $avatarPath,
            'rating' => $validated['rating'] ?? null,
            'is_active' => $validated['is_active'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ])->save();

        if ($previousAvatar !== null && $previousAvatar !== $avatarPath) {
            Storage::disk('public')->delete($previousAvatar);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function testimonialData(Testimonial $testimonial): array
    {
        return [
            'id' => $testimonial->id,
            'name' => $testimonial->name,
            'role' => (object) ($testimonial->role ?? []),
            'quote' => (object) $testimonial->quote,
            'display_role' => collect($testimonial->role ?? [])->filter()->first(),
            'display_quote' => collect($testimonial->quote)->filter()->first(),
            'avatar_url' => $testimonial->avatar_url,
            'rating' => $testimonial->rating,
            'is_active' => $testimonial->is_active,
            'sort_order' => $testimonial->sort_order,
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
