<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class UserMembershipController extends Controller
{
    /**
     * Grant a membership without a payment.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'membership_plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'id')->where('is_active', true)],
            'access_type' => ['required', Rule::in(['plan', 'until', 'lifetime'])],
            'ends_at' => ['nullable', 'required_if:access_type,until', 'date', 'after:now'],
            'note' => ['nullable', 'string', 'max:255'],
        ], attributes: ['membership_plan_id' => 'paket', 'access_type' => 'masa aktif', 'ends_at' => 'tanggal berakhir', 'note' => 'catatan']);

        DB::transaction(function () use ($request, $user, $validated): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($user->hasActiveMembership()) {
                throw ValidationException::withMessages(['membership_plan_id' => 'Pengguna ini sudah punya membership aktif. Perpanjang yang ada.']);
            }

            $plan = MembershipPlan::query()->findOrFail($validated['membership_plan_id'], ['id', 'duration_days']);

            $user->memberships()->create([
                'membership_plan_id' => $plan->id,
                'granted_by' => $request->user()->id,
                'note' => $validated['note'] ?? null,
                'status' => MembershipStatus::Active,
                'starts_at' => now(),
                'ends_at' => $this->endDate($validated, $plan),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Membership diberikan.']);

        return to_route('admin.users.show', $user);
    }

    /**
     * Change when a membership ends. Shared seats follow their owner.
     */
    public function update(Request $request, User $user, Membership $membership): RedirectResponse
    {
        $validated = $request->validate([
            'access_type' => ['required', Rule::in(['until', 'lifetime'])],
            'ends_at' => ['nullable', 'required_if:access_type,until', 'date', 'after:now'],
            'note' => ['nullable', 'string', 'max:255'],
        ], attributes: ['access_type' => 'masa aktif', 'ends_at' => 'tanggal berakhir', 'note' => 'catatan']);

        DB::transaction(function () use ($user, $membership, $validated): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedMembership = Membership::query()->whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($lockedMembership->status === MembershipStatus::Revoked) {
                throw ValidationException::withMessages(['ends_at' => 'Membership yang dicabut tidak bisa diperpanjang.']);
            }

            if ($lockedMembership->parent_membership_id !== null) {
                throw ValidationException::withMessages(['ends_at' => 'Masa aktif kursi mengikuti pemilik paket.']);
            }

            $hasOtherActiveMembership = $user->memberships()->currentlyActive()->whereKeyNot($lockedMembership->id)->exists();

            if ($hasOtherActiveMembership) {
                throw ValidationException::withMessages(['ends_at' => 'Pengguna ini sudah punya membership aktif lain.']);
            }

            $endsAt = $validated['access_type'] === 'lifetime' ? null : Carbon::parse($validated['ends_at']);

            $lockedMembership->update([
                'ends_at' => $endsAt,
                'note' => $validated['note'] ?? $lockedMembership->note,
            ]);

            $lockedMembership->seatMemberships()->where('status', MembershipStatus::Active)->update(['ends_at' => $endsAt]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Masa aktif diperbarui.']);

        return to_route('admin.users.show', $user);
    }

    /**
     * End a membership and every seat shared from it.
     */
    public function revoke(User $user, Membership $membership): RedirectResponse
    {
        $wasRevoked = DB::transaction(function () use ($membership): bool {
            $lockedMembership = Membership::query()->whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($lockedMembership->status === MembershipStatus::Revoked) {
                return false;
            }

            Membership::query()
                ->where(fn ($query) => $query->whereKey($lockedMembership->id)->orWhere('parent_membership_id', $lockedMembership->id))
                ->where('status', MembershipStatus::Active)
                ->update(['status' => MembershipStatus::Revoked, 'revoked_at' => now()]);

            return true;
        });

        Inertia::flash('toast', $wasRevoked
            ? ['type' => 'success', 'message' => 'Membership dicabut.']
            : ['type' => 'error', 'message' => 'Membership ini sudah dicabut.']);

        return to_route('admin.users.show', $user);
    }

    /**
     * @param  array{access_type: string, ends_at?: string|null}  $validated
     */
    private function endDate(array $validated, MembershipPlan $plan): ?CarbonInterface
    {
        return match ($validated['access_type']) {
            'until' => Carbon::parse($validated['ends_at']),
            'lifetime' => null,
            default => $plan->duration_days === null ? null : now()->addDays($plan->duration_days),
        };
    }
}
