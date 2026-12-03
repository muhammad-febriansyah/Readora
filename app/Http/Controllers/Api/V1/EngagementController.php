<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentLocale;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\DeviceToken;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EngagementController extends Controller
{
    /**
     * Banners that are live for a placement.
     */
    public function banners(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $validated = $request->validate(['placement' => ['nullable', Rule::in(Banner::PLACEMENTS)]]);
        $locale = $locales->resolve($request);

        $banners = Banner::query()
            ->live()
            ->when($validated['placement'] ?? null, fn ($query, string $placement) => $query->where('placement', $placement))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $banners->map(fn (Banner $banner): array => [
            'id' => $banner->id,
            'placement' => $banner->placement,
            'title' => $this->localized($banner->title, $locale),
            'body' => $this->localized($banner->body ?? [], $locale),
            'image_url' => $banner->image_url,
            'link_url' => $banner->link_url,
        ])->values()]);
    }

    /**
     * Published announcements with the member's read state.
     */
    public function notifications(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $locale = $locales->resolve($request);
        $user = $request->user();

        $announcements = Announcement::query()
            ->visibleTo($user)
            ->withExists(['readers as is_read' => fn ($query) => $query->where('users.id', $user->id)])
            ->latest('published_at')
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $announcements->getCollection()->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'type' => Announcement::TYPE,
                'title' => $this->localized($announcement->title, $locale),
                'body' => $this->localized($announcement->body, $locale),
                'link_url' => $announcement->link_url,
                'is_read' => (bool) $announcement->getAttribute('is_read'),
                'published_at' => $announcement->published_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $announcements->currentPage(),
                'last_page' => $announcements->lastPage(),
                'total' => $announcements->total(),
                'unread_count' => Announcement::query()->unreadBy($user)->count(),
            ],
        ]);
    }

    /**
     * Mark one announcement as read.
     */
    public function markNotificationRead(Request $request, Announcement $announcement): JsonResponse
    {
        abort_if($announcement->published_at === null || $announcement->published_at->isFuture(), 404);

        DB::table('announcement_reads')->insertOrIgnore([
            'announcement_id' => $announcement->id,
            'user_id' => $request->user()->id,
            'read_at' => now(),
        ]);

        return response()->json(['data' => ['is_read' => true]]);
    }

    /**
     * Mark every announcement the member can see as read.
     */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $readAt = now();

        $rows = Announcement::query()
            ->unreadBy($user)
            ->pluck('id')
            ->map(fn (int $id): array => ['announcement_id' => $id, 'user_id' => $user->id, 'read_at' => $readAt])
            ->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('announcement_reads')->insertOrIgnore($chunk);
        }

        return response()->json(['data' => ['unread_count' => Announcement::query()->unreadBy($user)->count()]]);
    }

    /**
     * Register this device for push notifications.
     */
    public function registerDevice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', Rule::in(['android', 'ios'])],
        ]);

        DeviceToken::query()->updateOrCreate(['token' => $validated['token']], [
            'user_id' => $request->user()->id,
            'platform' => $validated['platform'],
            'last_seen_at' => now(),
        ]);

        return response()->json(['message' => __('Perangkat terdaftar.')]);
    }

    /**
     * Remove this device from push notifications.
     */
    public function removeDevice(Request $request): JsonResponse
    {
        $validated = $request->validate(['token' => ['required', 'string', 'max:512']]);

        DeviceToken::query()->where('user_id', $request->user()->id)->where('token', $validated['token'])->delete();

        return response()->json(['message' => __('Perangkat dihapus.')]);
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function localized(array $values, ContentLocale $locale): ?string
    {
        return $values[$locale->value] ?? collect($values)->filter()->first();
    }
}
