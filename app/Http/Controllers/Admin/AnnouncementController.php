<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentLocale;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    use ValidatesListFilters;

    /**
     * List announcements with their read counts.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['published_at', 'readers_count']);

        $announcements = Announcement::query()
            ->withCount('readers')
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('title', $this->likePattern($search)))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => collect($announcement->title)->filter()->first(),
                'body' => collect($announcement->body)->filter()->first(),
                'readers_count' => (int) $announcement->getAttribute('readers_count'),
                'published_at' => $announcement->published_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/announcements/index', [
            'announcements' => $announcements,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
            'locales' => array_map(fn (ContentLocale $locale): array => ['value' => $locale->value, 'label' => $locale->label()], ContentLocale::cases()),
        ]);
    }

    /**
     * Publish an announcement to every member's notification inbox.
     */
    public function store(Request $request): RedirectResponse
    {
        $locales = implode(',', ContentLocale::values());

        $validated = $request->validate([
            'title' => ['required', "array:{$locales}"],
            'title.*' => ['nullable', 'required_with:body.*', 'string', 'max:120'],
            'title.id' => ['required_without_all:title.en,title.ms', 'nullable', 'required_with:body.id', 'string', 'max:120'],
            'body' => ['required', "array:{$locales}"],
            'body.*' => ['nullable', 'required_with:title.*', 'string', 'max:1000'],
            'body.id' => ['required_without_all:body.en,body.ms', 'nullable', 'required_with:title.id', 'string', 'max:1000'],
            'link_url' => ['nullable', 'url:https', 'max:500'],
        ], [
            'title.id.required_without_all' => 'Isi judul pengumuman minimal dalam satu bahasa.',
            'body.id.required_without_all' => 'Isi pengumuman minimal dalam satu bahasa.',
        ], ['title.*' => 'judul', 'title.id' => 'judul', 'body.*' => 'isi', 'body.id' => 'isi', 'link_url' => 'tautan']);

        Announcement::query()->create([
            'title' => array_filter($validated['title']),
            'body' => array_filter($validated['body']),
            'link_url' => $validated['link_url'] ?? null,
            'created_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengumuman diterbitkan.']);

        return to_route('admin.announcements.index');
    }

    /**
     * Delete an announcement.
     */
    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengumuman dihapus.']);

        return to_route('admin.announcements.index');
    }
}
