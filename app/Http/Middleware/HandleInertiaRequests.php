<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Repositories\AdminNotificationRepository;
use App\Repositories\SettingRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $branding = fn (): array => app(SettingRepository::class)->branding();

        return [
            ...parent::share($request),
            'name' => fn (): string => $branding()['name'],
            'site' => fn (): array => [
                'logo_url' => $branding()['logo_url'],
                'favicon_url' => $branding()['favicon_url'],
            ],
            'auth' => [
                'user' => fn (): ?array => $this->sharedUser($request->user()),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'notificationCount' => fn (): int => $request->user()?->isAdmin()
                ? app(AdminNotificationRepository::class)->count()
                : 0,
            'notifications' => Inertia::optional(fn (): array => $request->user()?->isAdmin()
                ? app(AdminNotificationRepository::class)->latest()
                : []),
        ];
    }

    /**
     * Only the account fields the pages use, so hidden flags and timestamps stay on the server.
     *
     * @return array{id: int, name: string, email: string, role: string, avatar_url: string|null, email_verified_at: string|null, created_at: string|null, updated_at: string|null}|null
     */
    private function sharedUser(?User $user): ?array
    {
        return $user === null ? null : [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'avatar_url' => $user->avatar_url,
            'email_verified_at' => $user->email_verified_at?->toJSON(),
            'created_at' => $user->created_at?->toJSON(),
            'updated_at' => $user->updated_at?->toJSON(),
        ];
    }
}
