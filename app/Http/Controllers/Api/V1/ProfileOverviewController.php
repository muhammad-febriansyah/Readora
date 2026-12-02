<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Highlight;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\ReadingActivity;
use App\Models\ReadingProgress;
use App\Models\ReadingStreak;
use App\Models\RefundRequest;
use App\Models\User;
use App\Services\ReaderClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What the profile tab and the membership page of the app show.
 */
class ProfileOverviewController extends Controller
{
    public function __invoke(Request $request, ReaderClock $clock): JsonResponse
    {
        $request->validate(ReaderClock::rules());
        $user = $request->user();
        $today = $clock->today($request);
        $streak = ReadingStreak::query()->where('user_id', $user->id)->first();

        return response()->json(['data' => [
            'streak_days' => $streak === null ? 0 : $streak->currentDaysOn($today),
            'completed_count' => ReadingProgress::query()->where('user_id', $user->id)->whereNotNull('completed_at')->count(),
            'month_seconds' => (int) ReadingActivity::query()
                ->where('user_id', $user->id)
                ->whereBetween('activity_date', [$today->startOfMonth()->toDateString(), $today->endOfMonth()->toDateString()])
                ->sum('seconds'),
            'interests_count' => $user->interests()->count(),
            'highlights_count' => Highlight::query()->where('user_id', $user->id)->count(),
            'unread_notifications' => Announcement::query()
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->where('published_at', '>=', $user->created_at)
                ->whereDoesntHave('readers', fn ($query) => $query->where('users.id', $user->id))
                ->count(),
            'membership' => $this->membership($user),
            'price_from' => $this->priceFrom($user),
            'last_order' => $this->lastOrder($user),
        ]]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function membership(User $user): ?array
    {
        /** @var Membership|null $membership */
        $membership = $user->memberships()
            ->currentlyActive()
            ->with(['plan:id,name,seats', 'parent.user:id,name'])
            ->latest('starts_at')
            ->latest('id')
            ->first();

        return $membership === null ? null : [
            'plan' => $membership->plan->name,
            'ends_at' => $membership->ends_at?->toIso8601String(),
            'seats' => $membership->plan->seats,
            'is_owner' => $membership->parent_membership_id === null,
            'shared_by' => $membership->parent?->user?->name,
        ];
    }

    /**
     * The cheapest plan, for members who can still subscribe.
     */
    private function priceFrom(User $user): ?int
    {
        $price = $user->hasActiveMembership() ? null : MembershipPlan::query()->where('is_active', true)->min('price');

        return $price === null ? null : (int) $price;
    }

    /**
     * The latest paid order of a plan and until when it can be refunded.
     *
     * @return array<string, mixed>|null
     */
    private function lastOrder(User $user): ?array
    {
        /** @var Order|null $order */
        $order = $user->orders()
            ->where('status', OrderStatus::Paid)
            ->whereNotNull('membership_plan_id')
            ->with(['plan:id,name', 'refundRequests:id,order_id,status'])
            ->latest('paid_at')
            ->latest('id')
            ->first();

        if ($order === null) {
            return null;
        }

        $refundableUntil = $order->paid_at?->addDays(RefundRequest::WINDOW_DAYS);
        $hasRefund = $order->refundRequests->contains(fn (RefundRequest $refund): bool => in_array($refund->status, [RefundStatus::Pending, RefundStatus::Approved], true));

        return [
            'id' => $order->id,
            'plan' => $order->plan->name,
            'total' => $order->total,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'refund_status' => $order->refundRequests->sortByDesc('id')->first()?->status->value,
            'refundable_until' => ! $hasRefund && $refundableUntil?->isFuture() ? $refundableUntil->toIso8601String() : null,
        ];
    }
}
