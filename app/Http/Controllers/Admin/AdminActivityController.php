<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\User;
use App\Services\AdminActivityLabels;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminActivityController extends Controller
{
    use ValidatesListFilters;

    /**
     * List changes made in the admin panel.
     */
    public function index(Request $request, AdminActivityLabels $labels): Response
    {
        $filters = $this->listFilters($request, ['created_at'], [
            'admin' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $activities = AdminActivity::query()
            ->with('user:id,name,email')
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('path', $this->likePattern($search)))
            ->when($filters['admin'], fn ($query, int|string $adminId) => $query->where('user_id', $adminId))
            ->when($filters['action'], fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['from'], fn ($query, string $from) => $query->where('created_at', '>=', now()->parse($from)->startOfDay()))
            ->when($filters['until'], fn ($query, string $until) => $query->where('created_at', '<=', now()->parse($until)->endOfDay()))
            ->orderBy('created_at', $filters['sort'] === 'created_at' ? $filters['direction'] : 'desc')
            ->orderByDesc('id')
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (AdminActivity $activity): array => [
                'id' => $activity->id,
                'action' => $activity->action,
                'label' => $labels->label($activity->action),
                'method' => $activity->method,
                'path' => $activity->path,
                'subject' => (object) ($activity->subject ?? []),
                'admin' => $activity->user === null ? null : ['id' => $activity->user->id, 'name' => $activity->user->name, 'email' => $activity->user->email],
                'ip_address' => $activity->ip_address,
                'created_at' => $activity->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/activity/index', [
            'activities' => $activities,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
            'actions' => fn (): array => $labels->options(),
            'admins' => fn (): array => User::query()->where('role', UserRole::Admin)->orderBy('name')->get(['id', 'name'])->map(fn (User $admin): array => ['value' => (string) $admin->id, 'label' => $admin->name])->all(),
        ]);
    }
}
