<?php

namespace App\Actions\Payments;

use App\Enums\AffiliateStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Affiliate;
use App\Models\Coupon;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutAction
{
    private const int ORDER_LIFETIME_HOURS = 24;

    public function __construct(
        private PaymentGateway $gateway,
        private CompleteOrderAction $completeOrder,
    ) {}

    /**
     * Create or reuse an order and its hosted payment page.
     *
     * @throws PaymentGatewayException
     * @throws ValidationException
     */
    public function handle(User $user, MembershipPlan $plan, ?string $couponCode = null, ?string $referralCode = null): Order
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan' => 'Paket ini tidak tersedia.']);
        }

        if ($user->hasActiveMembership()) {
            throw ValidationException::withMessages(['plan' => 'Kamu sudah punya membership aktif.']);
        }

        $coupon = $this->redeemableCoupon($couponCode);
        $affiliateId = $this->referringAffiliateId($user, $referralCode);
        $discount = $coupon?->discountFor($plan->price) ?? 0;
        $total = $plan->price - $discount;

        $pendingOrder = $this->reusableOrder($user, $plan, $coupon, $total, $affiliateId);

        if ($pendingOrder !== null) {
            return $pendingOrder;
        }

        $order = Order::query()->create([
            'order_number' => 'RDR'.now()->format('ymd').Str::upper(Str::random(12)),
            'user_id' => $user->id,
            'membership_plan_id' => $plan->id,
            'coupon_id' => $coupon?->id,
            'affiliate_id' => $affiliateId,
            'subtotal' => $plan->price,
            'discount' => $discount,
            'total' => $total,
            'currency' => 'IDR',
            'status' => OrderStatus::Pending,
            'expires_at' => now()->addHours(self::ORDER_LIFETIME_HOURS),
        ]);

        if ($total === 0) {
            return $this->completeOrder->handle($order)->load('payments');
        }

        try {
            $paymentLink = $this->gateway->createPaymentLink($order);
        } catch (PaymentGatewayException $exception) {
            $order->update(['status' => OrderStatus::Failed]);

            throw $exception;
        }

        DB::transaction(fn () => $order->payments()->create([
            'provider' => $this->gateway->provider(),
            'provider_reference' => $paymentLink->reference,
            'payment_url' => $paymentLink->url,
            'amount' => $order->total,
            'status' => PaymentStatus::Pending,
            'expires_at' => $order->expires_at,
        ]));

        return $order->load('payments');
    }

    /**
     * @throws ValidationException
     */
    private function redeemableCoupon(?string $couponCode): ?Coupon
    {
        if (blank($couponCode)) {
            return null;
        }

        $coupon = Coupon::query()->where('code', Str::upper(trim($couponCode)))->first();

        if ($coupon === null || ! $coupon->isRedeemable()) {
            throw ValidationException::withMessages(['coupon' => 'Kupon tidak valid atau sudah habis.']);
        }

        return $coupon;
    }

    /**
     * @throws ValidationException
     */
    private function referringAffiliateId(User $user, ?string $referralCode): ?int
    {
        if (blank($referralCode)) {
            return null;
        }

        $affiliate = Affiliate::query()
            ->where('code', Str::upper(trim($referralCode)))
            ->where('status', AffiliateStatus::Active)
            ->first(['id', 'user_id']);

        if ($affiliate === null || $affiliate->user_id === $user->id) {
            throw ValidationException::withMessages(['referral' => 'Kode referral tidak valid.']);
        }

        return $affiliate->id;
    }

    private function reusableOrder(User $user, MembershipPlan $plan, ?Coupon $coupon, int $total, ?int $affiliateId): ?Order
    {
        if ($total === 0) {
            return null;
        }

        return Order::query()
            ->with('payments')
            ->where('user_id', $user->id)
            ->where('membership_plan_id', $plan->id)
            ->where('coupon_id', $coupon?->id)
            ->where('affiliate_id', $affiliateId)
            ->where('total', $total)
            ->where('status', OrderStatus::Pending)
            ->where('expires_at', '>', now()->addMinutes(5))
            ->whereHas('payments', fn ($query) => $query->where('status', PaymentStatus::Pending)->whereNotNull('payment_url'))
            ->latest('id')
            ->first();
    }
}
