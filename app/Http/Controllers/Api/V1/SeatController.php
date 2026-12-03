<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\MembershipInvite;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SeatController extends Controller
{
    /**
     * Show who shares the member's plan and the open invites.
     */
    public function index(Request $request): JsonResponse
    {
        $membership = $this->ownedMembership($request->user());

        if ($membership === null) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => $this->seatData($membership)]);
    }

    /**
     * Create an invite code for a free seat.
     */
    public function invite(Request $request): JsonResponse
    {
        $membership = $this->ownedMembership($request->user());

        if ($membership === null) {
            throw ValidationException::withMessages(['seat' => __('Paket kamu tidak punya kursi tambahan.')]);
        }

        $invite = DB::transaction(function () use ($membership): MembershipInvite {
            $lockedMembership = Membership::query()->whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($this->usedExtraSeats($lockedMembership) >= $membership->plan->seats - 1) {
                throw ValidationException::withMessages(['seat' => __('Semua kursi sudah terpakai.')]);
            }

            return $lockedMembership->invites()->create(['code' => Str::upper(Str::random(10))]);
        });

        return response()->json(['data' => ['id' => $invite->id, 'code' => $invite->code]], 201);
    }

    /**
     * Cancel an unused invite.
     */
    public function cancelInvite(Request $request, MembershipInvite $invite): JsonResponse
    {
        $membership = $this->ownedMembership($request->user());

        abort_unless($membership !== null && $invite->membership_id === $membership->id && $invite->redeemed_at === null, 404);

        $invite->delete();

        return response()->json(['message' => __('Undangan dibatalkan.')]);
    }

    /**
     * Join a shared plan with an invite code.
     */
    public function redeem(Request $request): JsonResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $request->user();

        DB::transaction(function () use ($validated, $user): void {
            $invite = MembershipInvite::query()->where('code', Str::upper(trim($validated['code'])))->lockForUpdate()->first();
            $owner = $invite === null ? null : Membership::query()->currentlyActive()->whereKey($invite->membership_id)->first();

            if ($invite === null || $invite->redeemed_at !== null || $owner === null) {
                throw ValidationException::withMessages(['code' => __('Kode undangan tidak valid.')]);
            }

            if ($owner->user_id === $user->id || $user->hasActiveMembership()) {
                throw ValidationException::withMessages(['code' => __('Akun ini sudah punya membership aktif.')]);
            }

            $invite->update(['redeemed_by' => $user->id, 'redeemed_at' => now()]);

            Membership::query()->create([
                'user_id' => $user->id,
                'membership_plan_id' => $owner->membership_plan_id,
                'parent_membership_id' => $owner->id,
                'status' => MembershipStatus::Active,
                'starts_at' => now(),
                'ends_at' => $owner->ends_at,
            ]);
        });

        return response()->json(['message' => __('Berhasil bergabung.')], 201);
    }

    /**
     * Remove a member from a shared plan.
     */
    public function remove(Request $request, Membership $seat): JsonResponse
    {
        $membership = $this->ownedMembership($request->user());

        abort_unless($membership !== null && $seat->parent_membership_id === $membership->id, 404);

        $seat->update(['status' => MembershipStatus::Revoked, 'revoked_at' => now()]);

        return response()->json(['message' => __('Anggota dihapus.')]);
    }

    private function ownedMembership(User $user): ?Membership
    {
        return $user->memberships()
            ->currentlyActive()
            ->whereNull('parent_membership_id')
            ->whereHas('plan', fn ($query) => $query->where('seats', '>', 1))
            ->with('plan:id,name,seats')
            ->latest('starts_at')
            ->first();
    }

    private function usedExtraSeats(Membership $membership): int
    {
        return $membership->seatMemberships()->where('status', MembershipStatus::Active)->count()
            + $membership->invites()->whereNull('redeemed_at')->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function seatData(Membership $membership): array
    {
        $membership->load([
            'seatMemberships' => fn ($query) => $query->where('status', MembershipStatus::Active)->with('user:id,name,avatar'),
            'invites' => fn ($query) => $query->whereNull('redeemed_at'),
        ]);

        return [
            'plan' => $membership->plan->name,
            'seats' => $membership->plan->seats,
            'members' => $membership->seatMemberships->map(fn (Membership $seat): array => ['id' => $seat->id, 'name' => $seat->user->name, 'avatar_url' => $seat->user->avatar_url])->values(),
            'invites' => $membership->invites->map(fn (MembershipInvite $invite): array => ['id' => $invite->id, 'code' => $invite->code])->values(),
        ];
    }
}
