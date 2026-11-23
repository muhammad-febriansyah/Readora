<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payments\CheckoutAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * List the member's orders.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()->orders()
            ->with(['plan:id,slug,name', 'payments:id,order_id,payment_url,status', 'refundRequests:id,order_id,status'])
            ->latest()
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $orders->getCollection()->map(fn (Order $order): array => $this->orderData($order))->values(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Start checkout for a plan.
     */
    public function store(Request $request, CheckoutAction $checkout): JsonResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', Rule::exists('membership_plans', 'slug')],
            'coupon' => ['nullable', 'string', 'max:40'],
            'referral' => ['nullable', 'string', 'max:20'],
        ]);

        $plan = MembershipPlan::query()->where('slug', $validated['plan'])->firstOrFail();

        try {
            $order = $checkout->handle($request->user(), $plan, $validated['coupon'] ?? null, $validated['referral'] ?? null);
        } catch (PaymentGatewayException $exception) {
            Log::warning('Checkout failed.', ['message' => $exception->getMessage()]);

            return response()->json(['message' => 'Pembayaran sedang tidak tersedia. Coba lagi nanti.'], 503);
        }

        return response()->json(['data' => $this->orderData($order->load(['plan:id,slug,name', 'payments', 'refundRequests:id,order_id,status']))], 201);
    }

    /**
     * Show one of the member's orders.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return response()->json(['data' => $this->orderData($order->load(['plan:id,slug,name', 'payments:id,order_id,payment_url,status', 'refundRequests:id,order_id,status']))]);
    }

    /**
     * Request a refund within the guarantee window.
     */
    public function requestRefund(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $validated = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        if ($order->status !== OrderStatus::Paid || $order->paid_at === null || $order->paid_at->lt(now()->subDays(RefundRequest::WINDOW_DAYS))) {
            throw ValidationException::withMessages(['order' => 'Order ini tidak bisa diajukan refund.']);
        }

        if ($order->refundRequests()->whereIn('status', [RefundStatus::Pending, RefundStatus::Approved])->exists()) {
            throw ValidationException::withMessages(['order' => 'Refund untuk order ini sudah diajukan.']);
        }

        $refund = $order->refundRequests()->create([
            'user_id' => $request->user()->id,
            'reason' => $validated['reason'],
            'status' => RefundStatus::Pending,
        ]);

        return response()->json(['data' => ['id' => $refund->id, 'status' => $refund->status->value]], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderData(Order $order): array
    {
        /** @var Payment|null $pendingPayment */
        $pendingPayment = $order->payments->first(fn (Payment $payment): bool => $payment->status === PaymentStatus::Pending);

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'plan' => ['slug' => $order->plan->slug, 'name' => $order->plan->name],
            'subtotal' => $order->subtotal,
            'discount' => $order->discount,
            'total' => $order->total,
            'currency' => $order->currency,
            'status' => $order->status->value,
            'payment_url' => $order->status === OrderStatus::Pending ? $pendingPayment?->payment_url : null,
            'refund_status' => $order->refundRequests->sortByDesc('id')->first()?->status->value,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'expires_at' => $order->expires_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
