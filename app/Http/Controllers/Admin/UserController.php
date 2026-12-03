<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\UpdateUserAvatarAction;
use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\AiTokenTransaction;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\User;
use App\Services\Ai\AiTokenWallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    use ValidatesListFilters;

    private const int HISTORY_LIMIT = 20;

    /**
     * List users for admins.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['name', 'email', 'created_at'], [
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'state' => ['nullable', Rule::in(['active', 'inactive'])],
            'membership' => ['nullable', Rule::in(['active', 'none'])],
        ]);

        $users = User::query()
            ->select(['id', 'name', 'email', 'avatar', 'role', 'deactivated_at', 'email_verified_at', 'created_at'])
            ->withExists(['memberships as has_active_membership' => fn ($query) => $query->currentlyActive()])
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query->whereLike('name', $pattern)->orWhereLike('email', $pattern));
            })
            ->when($filters['role'], fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['state'] === 'active', fn ($query) => $query->whereNull('deactivated_at'))
            ->when($filters['state'] === 'inactive', fn ($query) => $query->whereNotNull('deactivated_at'))
            ->when($filters['membership'] === 'active', fn ($query) => $query->whereHas('memberships', fn ($query) => $query->currentlyActive()))
            ->when($filters['membership'] === 'none', fn ($query) => $query->whereDoesntHave('memberships', fn ($query) => $query->currentlyActive()))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (User $user): array => $this->userRow($user));

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
        ]);
    }

    /**
     * Show the form for creating a user.
     */
    public function create(): Response
    {
        return Inertia::render('admin/users/create');
    }

    /**
     * Store a new user.
     */
    public function store(SaveUserRequest $request, UpdateUserAvatarAction $updateAvatar): RedirectResponse
    {
        $validated = $request->validated();

        $user = new User(collect($validated)->only(['name', 'email', 'phone', 'address', 'password'])->all());
        $user->forceFill([
            'role' => $validated['role'],
            'email_verified_at' => $validated['is_verified'] ? now() : null,
        ])->save();

        if ($request->hasFile('avatar')) {
            $updateAvatar->handle($user, $request->file('avatar'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna dibuat.']);

        return to_route('admin.users.show', $user);
    }

    /**
     * Show one user with their membership and order history.
     */
    public function show(Request $request, User $user, AiTokenWallet $wallet): Response
    {
        $deleteBlockedReason = $this->blockedDeletionReason($request->user(), $user);
        $statusBlockedReason = $this->blockedStatusReason($request->user(), $user);
        $memberships = $user->memberships()
            ->with(['plan:id,name', 'order:id,order_number', 'parent:id,user_id', 'parent.user:id,name', 'grantedBy:id,name'])
            ->latest('starts_at')
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get(['id', 'user_id', 'membership_plan_id', 'order_id', 'parent_membership_id', 'granted_by', 'note', 'status', 'starts_at', 'ends_at', 'revoked_at']);
        $orders = $user->orders()
            ->with(['plan:id,name', 'aiTopUpPackage:id,name'])
            ->latest()
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get(['id', 'order_number', 'user_id', 'membership_plan_id', 'ai_top_up_package_id', 'total', 'status', 'paid_at', 'created_at']);

        $tokenTransactions = AiTokenTransaction::query()
            ->where('user_id', $user->id)
            ->with('order:id,order_number')
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get();

        return Inertia::render('admin/users/show', [
            'managedUser' => [
                ...$this->userRow($user),
                'has_active_membership' => $user->hasActiveMembership(),
                'phone' => $user->phone,
                'address' => $user->address,
                'location' => $user->location === null ? null : [
                    'city' => $user->location->city,
                    'province' => $user->location->province,
                    'country' => $user->location->country,
                    'updated_at' => $user->location->updated_at?->toIso8601String(),
                ],
                'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
                'passkeys_count' => $user->passkeys()->count(),
                'updated_at' => $user->updated_at?->toIso8601String(),
            ],
            'memberships' => $memberships->map(fn (Membership $membership): array => $this->membershipRow($membership))->values(),
            'orders' => $orders->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'plan' => $order->itemName(),
                'total' => $order->total,
                'status' => $order->status->value,
                'paid_at' => $order->paid_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
            ])->values(),
            'aiTokens' => [
                'balance' => $wallet->balance($user->id),
                'transactions' => $tokenTransactions->map(fn (AiTokenTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'type' => $transaction->type->value,
                    'label' => $transaction->type->label(),
                    'feature' => $transaction->feature?->label(),
                    'order' => $transaction->order === null ? null : ['id' => $transaction->order->id, 'order_number' => $transaction->order->order_number],
                    'amount' => $transaction->amount,
                    'balance_after' => $transaction->balance_after,
                    'created_at' => $transaction->created_at?->toIso8601String(),
                ])->values(),
            ],
            'plans' => MembershipPlan::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'duration_days']),
            'canChangeStatus' => $statusBlockedReason === null,
            'statusBlockedReason' => $statusBlockedReason,
            'canDelete' => $deleteBlockedReason === null,
            'deleteBlockedReason' => $deleteBlockedReason,
        ]);
    }

    /**
     * Show the form for editing a user.
     */
    public function edit(Request $request, User $user): Response
    {
        return Inertia::render('admin/users/edit', [
            'managedUser' => [
                ...$this->userRow($user),
                'phone' => $user->phone,
                'address' => $user->address,
            ],
            'isSelf' => $request->user()->is($user),
        ]);
    }

    /**
     * Update a user. A new password signs them out everywhere.
     */
    public function update(SaveUserRequest $request, User $user, UpdateUserAvatarAction $updateAvatar): RedirectResponse
    {
        $validated = $request->validated();
        $newPassword = $validated['password'] ?? null;

        DB::transaction(function () use ($request, $user, $validated, $newPassword): void {
            $user->fill(collect($validated)->only(['name', 'email', 'phone', 'address'])->all());

            if (! $request->isEditingOwnAccount()) {
                $user->forceFill([
                    'role' => $validated['role'],
                    'email_verified_at' => $validated['is_verified'] ? ($user->email_verified_at ?? now()) : null,
                ]);
            }

            if (filled($newPassword)) {
                $user->forceFill(['password' => $newPassword, 'remember_token' => Str::random(60)]);
                $this->endSessions($user);
            }

            $user->save();
        });

        if ($request->hasFile('avatar')) {
            $updateAvatar->handle($user, $request->file('avatar'));
        } elseif ($request->boolean('remove_avatar')) {
            $updateAvatar->handle($user, null);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna disimpan.']);

        return to_route('admin.users.show', $user);
    }

    /**
     * Delete a user while keeping their order records.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $blockedReason = DB::transaction(function () use ($request, $user): ?string {
            User::query()->where('role', UserRole::Admin)->lockForUpdate()->get(['id']);

            $blockedReason = $this->blockedDeletionReason($request->user(), $user);

            if ($blockedReason === null) {
                $this->endSessions($user);
                $user->delete();
            }

            return $blockedReason;
        });

        if ($blockedReason !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $blockedReason]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengguna dihapus.']);

        return to_route('admin.users.index');
    }

    /**
     * Deactivate an account and end its sessions.
     */
    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $blockedReason = $this->blockedStatusReason($request->user(), $user);

        if ($blockedReason !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $blockedReason]);

            return to_route('admin.users.show', $user);
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill(['deactivated_at' => now()])->save();
            $this->endSessions($user);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun dinonaktifkan.']);

        return to_route('admin.users.show', $user);
    }

    /**
     * Reactivate an account.
     */
    public function activate(User $user): RedirectResponse
    {
        $user->forceFill(['deactivated_at' => null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun diaktifkan kembali.']);

        return to_route('admin.users.show', $user);
    }

    /**
     * @return array{id: int, name: string, email: string, avatar_url: ?string, role: string, has_active_membership: bool, is_active: bool, is_verified: bool, created_at: ?string, deactivated_at: ?string}
     */
    private function userRow(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'role' => $user->role->value,
            'has_active_membership' => (bool) $user->getAttribute('has_active_membership'),
            'is_active' => $user->isActive(),
            'is_verified' => $user->email_verified_at !== null,
            'created_at' => $user->created_at?->toIso8601String(),
            'deactivated_at' => $user->deactivated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function membershipRow(Membership $membership): array
    {
        $status = match (true) {
            $membership->status === MembershipStatus::Revoked => 'revoked',
            $membership->starts_at->isFuture() => 'scheduled',
            $membership->ends_at?->isPast() === true => 'expired',
            default => 'active',
        };

        return [
            'id' => $membership->id,
            'plan' => $membership->plan->name,
            'source' => $membership->parent_membership_id !== null ? 'seat' : ($membership->order_id !== null ? 'order' : 'manual'),
            'order_id' => $membership->order_id,
            'order_number' => $membership->order?->order_number,
            'seat_owner' => $membership->parent?->user->name,
            'granted_by' => $membership->grantedBy?->name,
            'note' => $membership->note,
            'status' => $status,
            'starts_at' => $membership->starts_at->toIso8601String(),
            'ends_at' => $membership->ends_at?->toIso8601String(),
            'ends_at_input' => $membership->ends_at?->format('Y-m-d\TH:i'),
        ];
    }

    private function endSessions(User $user): void
    {
        $user->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return $user->isAdmin()
            && $user->isActive()
            && User::query()->where('role', UserRole::Admin)->whereNull('deactivated_at')->count() <= 1;
    }

    /**
     * Explain why an admin may not deactivate this account.
     */
    private function blockedStatusReason(User $admin, User $user): ?string
    {
        if ($admin->is($user)) {
            return 'Kamu tidak bisa menonaktifkan akun sendiri.';
        }

        return $this->isLastActiveAdmin($user) ? 'Admin aktif terakhir tidak bisa dinonaktifkan.' : null;
    }

    /**
     * Explain why an admin may not delete this account.
     */
    private function blockedDeletionReason(User $admin, User $user): ?string
    {
        if ($admin->is($user)) {
            return 'Kamu tidak bisa menghapus akun sendiri.';
        }

        return $this->isLastActiveAdmin($user) ? 'Admin aktif terakhir tidak bisa dihapus.' : null;
    }
}
