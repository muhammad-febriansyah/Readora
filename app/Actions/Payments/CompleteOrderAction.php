<?php

namespace App\Actions\Payments;

use App\Enums\MembershipStatus;
use App\Enums\OrderStatus;
use App\Models\Affiliate;
use App\Models\Coupon;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\ReferralConversion;
use App\Models\RefundRequest;
use App\Models\User;
use App\Notifications\PaymentSucceededNotification;
use App\Services\Ai\AiTokenWallet;
use Illuminate\Support\Facades\DB;

class CompleteOrderAction
{
    public function __construct(private AiTokenWallet $wallet) {}

    /**
     * Mark an order as paid and grant its membership or AI tokens exactly once.
     */
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedOrder->status, [OrderStatus::Paid, OrderStatus::Refunded], true)) {
                return $lockedOrder;
            }

            $lockedOrder->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

            if ($lockedOrder->coupon_id !== null) {
                Coupon::query()->whereKey($lockedOrder->coupon_id)->increment('redeemed_count');
            }

            if ($lockedOrder->isTopUp()) {
                $this->wallet->creditPurchase($lockedOrder);
            } elseif ($lockedOrder->user_id !== null) {
                $plan = MembershipPlan::query()->findOrFail($lockedOrder->membership_plan_id, ['id', 'duration_days']);

                Membership::query()->firstOrCreate(['order_id' => $lockedOrder->id], [
                    'user_id' => $lockedOrder->user_id,
                    'membership_plan_id' => $plan->id,
                    'status' => MembershipStatus::Active,
                    'starts_at' => now(),
                    'ends_at' => $plan->duration_days === null ? null : now()->addDays($plan->duration_days),
                ]);
            }

            $this->recordReferral($lockedOrder);
            $this->sendReceipt($lockedOrder);

            return $lockedOrder;
        });
    }

    /**
     * Email the receipt once the order is saved, so a rolled back payment never sends one.
     */
    private function sendReceipt(Order $order): void
    {
        if ($order->user_id === null) {
            return;
        }

        User::query()->find($order->user_id)?->notify((new PaymentSucceededNotification($order))->afterCommit());
    }

    private function recordReferral(Order $order): void
    {
        if ($order->affiliate_id === null || $order->total === 0) {
            return;
        }

        $affiliate = Affiliate::query()->whereNotNull('user_id')->find($order->affiliate_id, ['id', 'commission_percent']);

        if ($affiliate === null) {
            return;
        }

        ReferralConversion::query()->firstOrCreate(['order_id' => $order->id], [
            'affiliate_id' => $affiliate->id,
            'order_total' => $order->total,
            'commission' => (int) floor($order->total * $affiliate->commission_percent / 100),
            'status' => 'earned',
            'available_at' => now()->addDays(RefundRequest::WINDOW_DAYS),
        ]);
    }
}
