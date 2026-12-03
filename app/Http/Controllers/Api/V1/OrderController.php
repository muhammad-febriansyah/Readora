<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payments\CheckoutAction;
use App\Actions\Payments\CheckoutTopUpAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Http\Controllers\Controller;
use App\Models\AiTopUpPackage;
use App\Models\MembershipPlan;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Services\Ai\AiTokenWallet;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const string REFUND_COLUMNS = 'refundRequests:id,order_id,status,reason,admin_note,processed_at,created_at';

    /**
     * List the member's orders.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()->orders()
            ->with(['plan:id,slug,name', 'aiTopUpPackage:id,slug,name', 'payments:id,order_id,payment_url,status', self::REFUND_COLUMNS])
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

            return response()->json(['message' => __('Pembayaran sedang tidak tersedia. Coba lagi nanti.')], 503);
        }

        return response()->json(['data' => $this->orderData($order->load(['plan:id,slug,name', 'aiTopUpPackage:id,slug,name', 'payments', self::REFUND_COLUMNS]))], 201);
    }

    /**
     * Start checkout for an AI top-up package.
     */
    public function storeTopUp(Request $request, CheckoutTopUpAction $checkout): JsonResponse
    {
        $validated = $request->validate([
            'package' => ['required', 'string', Rule::exists('ai_top_up_packages', 'slug')],
        ]);

        $package = AiTopUpPackage::query()->where('slug', $validated['package'])->firstOrFail();

        try {
            $order = $checkout->handle($request->user(), $package);
        } catch (PaymentGatewayException $exception) {
            Log::warning('Top-up checkout failed.', ['message' => $exception->getMessage()]);

            return response()->json(['message' => __('Pembayaran sedang tidak tersedia. Coba lagi nanti.')], 503);
        }

        return response()->json(['data' => $this->orderData($order->load(['plan:id,slug,name', 'aiTopUpPackage:id,slug,name', 'payments', self::REFUND_COLUMNS]))], 201);
    }

    /**
     * Show one of the member's orders.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return response()->json(['data' => $this->orderData($order->load(['plan:id,slug,name', 'aiTopUpPackage:id,slug,name', 'payments:id,order_id,payment_url,status', self::REFUND_COLUMNS]))]);
    }

    /**
     * Request a refund within the guarantee window. Top-ups need all their tokens left, which are set aside meanwhile.
     */
    public function requestRefund(Request $request, Order $order, AiTokenWallet $wallet): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $validated = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);

        $refund = DB::transaction(function () use ($request, $order, $wallet, $validated): RefundRequest {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== OrderStatus::Paid || $order->paid_at === null || $order->paid_at->lt(now()->subDays(RefundRequest::WINDOW_DAYS))) {
                throw ValidationException::withMessages(['order' => __('Order ini tidak bisa diajukan refund.')]);
            }

            if ($order->refundRequests()->whereIn('status', [RefundStatus::Pending, RefundStatus::Approved])->exists()) {
                throw ValidationException::withMessages(['order' => __('Refund untuk order ini sudah diajukan.')]);
            }

            if ($order->isTopUp() && ! $wallet->holdForRefund($order)) {
                throw ValidationException::withMessages(['order' => __('Token dari order ini sudah terpakai.')]);
            }

            return $order->refundRequests()->create([
                'user_id' => $request->user()->id,
                'reason' => $validated['reason'],
                'status' => RefundStatus::Pending,
            ]);
        });

        return response()->json(['data' => ['id' => $refund->id, 'status' => $refund->status->value]], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderData(Order $order): array
    {
        /** @var Payment|null $pendingPayment */
        $pendingPayment = $order->payments->first(fn (Payment $payment): bool => $payment->status === PaymentStatus::Pending);
        /** @var RefundRequest|null $latestRefund */
        $latestRefund = $order->refundRequests->sortByDesc('id')->first();

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'type' => $order->isTopUp() ? 'ai_top_up' : 'membership',
            'plan' => $order->plan === null ? null : ['slug' => $order->plan->slug, 'name' => $order->plan->name],
            'top_up' => $order->aiTopUpPackage === null ? null : ['slug' => $order->aiTopUpPackage->slug, 'name' => $order->aiTopUpPackage->name, 'tokens' => $order->ai_tokens],
            'subtotal' => $order->subtotal,
            'discount' => $order->discount,
            'total' => $order->total,
            'currency' => $order->currency,
            'status' => $order->status->value,
            'payment_url' => $order->status === OrderStatus::Pending ? $pendingPayment?->payment_url : null,
            'refund_status' => $latestRefund?->status->value,
            'refund' => $latestRefund === null ? null : [
                'id' => $latestRefund->id,
                'status' => $latestRefund->status->value,
                'reason' => $latestRefund->reason,
                'admin_note' => $latestRefund->admin_note,
                'requested_at' => $latestRefund->created_at?->toIso8601String(),
                'processed_at' => $latestRefund->processed_at?->toIso8601String(),
                // An admin approves a refund only after making the transfer, so it is refunded at that moment.
                'refunded_at' => $latestRefund->status === RefundStatus::Approved ? $latestRefund->processed_at?->toIso8601String() : null,
            ],
            'paid_at' => $order->paid_at?->toIso8601String(),
            'expires_at' => $order->expires_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
