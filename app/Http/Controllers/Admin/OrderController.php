<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RefundRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    use ValidatesListFilters;

    /**
     * List orders.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['order_number', 'total', 'created_at', 'paid_at'], [
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $orders = Order::query()
            ->with(['user:id,name,email', 'plan:id,name', 'aiTopUpPackage:id,name'])
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query
                    ->whereLike('order_number', $pattern)
                    ->orWhereHas('user', fn ($query) => $query->whereLike('email', $pattern)->orWhereLike('name', $pattern)));
            })
            ->when($filters['status'], fn ($query, string $status) => $query->where('status', $status))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Order $order): array => $this->orderRow($order));

        return Inertia::render('admin/orders/index', ['orders' => $orders, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Show one order with its payments and refund requests.
     */
    public function show(Order $order): Response
    {
        $order->load([
            'user:id,name,email',
            'plan:id,name',
            'aiTopUpPackage:id,name',
            'coupon:id,code',
            'membership:id,order_id,status,starts_at,ends_at,revoked_at',
            'payments:id,order_id,provider,provider_reference,provider_transaction_id,amount,status,paid_at,created_at',
            'refundRequests:id,order_id,reason,status,admin_note,processed_at,created_at',
        ]);

        return Inertia::render('admin/orders/show', [
            'order' => [
                ...$this->orderRow($order),
                'is_top_up' => $order->isTopUp(),
                'ai_tokens' => $order->ai_tokens,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'coupon' => $order->coupon?->code,
                'expires_at' => $order->expires_at?->toIso8601String(),
                'membership' => $order->membership === null ? null : [
                    'status' => $order->membership->status->value,
                    'starts_at' => $order->membership->starts_at->toIso8601String(),
                    'ends_at' => $order->membership->ends_at?->toIso8601String(),
                    'revoked_at' => $order->membership->revoked_at?->toIso8601String(),
                ],
                'payments' => $order->payments->map(fn (Payment $payment): array => [
                    'id' => $payment->id,
                    'provider' => $payment->provider,
                    'reference' => $payment->provider_reference,
                    'transaction_id' => $payment->provider_transaction_id,
                    'amount' => $payment->amount,
                    'status' => $payment->status->value,
                    'paid_at' => $payment->paid_at?->toIso8601String(),
                    'created_at' => $payment->created_at?->toIso8601String(),
                ])->values(),
                'refunds' => $order->refundRequests->map(fn (RefundRequest $refund): array => [
                    'id' => $refund->id,
                    'reason' => $refund->reason,
                    'status' => $refund->status->value,
                    'admin_note' => $refund->admin_note,
                    'processed_at' => $refund->processed_at?->toIso8601String(),
                    'created_at' => $refund->created_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderRow(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer' => $order->user === null ? null : ['id' => $order->user->id, 'name' => $order->user->name, 'email' => $order->user->email],
            'plan' => $order->itemName(),
            'total' => $order->total,
            'status' => $order->status->value,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
