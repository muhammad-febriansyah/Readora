<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AiTopUpPackage;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Validation\ValidationException;

class CheckoutTopUpAction
{
    public function __construct(private StartPaymentAction $startPayment) {}

    /**
     * Create or reuse a top-up order and its hosted payment page.
     *
     * @throws PaymentGatewayException
     * @throws ValidationException
     */
    public function handle(User $user, AiTopUpPackage $package): Order
    {
        if (! $package->is_active) {
            throw ValidationException::withMessages(['package' => __('Paket ini tidak tersedia.')]);
        }

        // AI features are for members, so tokens would be unusable without a membership.
        if (! $user->hasActiveMembership()) {
            throw ValidationException::withMessages(['package' => __('Top up khusus member.')]);
        }

        return $this->reusableOrder($user, $package) ?? $this->startPayment->handle(Order::query()->create([
            ...$this->startPayment->orderDefaults(),
            'user_id' => $user->id,
            'ai_top_up_package_id' => $package->id,
            'ai_tokens' => $package->tokens,
            'subtotal' => $package->price,
            'discount' => 0,
            'total' => $package->price,
        ]));
    }

    private function reusableOrder(User $user, AiTopUpPackage $package): ?Order
    {
        return Order::query()
            ->with('payments')
            ->where('user_id', $user->id)
            ->where('ai_top_up_package_id', $package->id)
            ->where('ai_tokens', $package->tokens)
            ->where('total', $package->price)
            ->where('status', OrderStatus::Pending)
            ->where('expires_at', '>', now()->addMinutes(5))
            ->whereHas('payments', fn ($query) => $query->where('status', PaymentStatus::Pending)->whereNotNull('payment_url'))
            ->latest('id')
            ->first();
    }
}
