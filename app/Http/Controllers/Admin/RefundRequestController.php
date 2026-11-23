<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Payments\ResolveRefundAction;
use App\Enums\RefundStatus;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\RefundRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RefundRequestController extends Controller
{
    use ValidatesListFilters;

    /**
     * List refund requests.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['created_at', 'processed_at'], [
            'status' => ['nullable', Rule::enum(RefundStatus::class)],
        ]);

        $refunds = RefundRequest::query()
            ->with(['user:id,name,email', 'order:id,order_number,total,paid_at'])
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query
                    ->whereRelation('order', 'order_number', 'like', $pattern)
                    ->orWhereRelation('user', 'email', 'like', $pattern));
            })
            ->when($filters['status'], fn ($query, string $status) => $query->where('status', $status))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (RefundRequest $refund): array => [
                'id' => $refund->id,
                'order_id' => $refund->order_id,
                'order_number' => $refund->order->order_number,
                'total' => $refund->order->total,
                'customer' => $refund->user === null ? null : ['name' => $refund->user->name, 'email' => $refund->user->email],
                'reason' => $refund->reason,
                'status' => $refund->status->value,
                'admin_note' => $refund->admin_note,
                'created_at' => $refund->created_at?->toIso8601String(),
                'processed_at' => $refund->processed_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/refunds/index', ['refunds' => $refunds, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Approve a refund after the money was transferred manually.
     */
    public function approve(Request $request, RefundRequest $refund, ResolveRefundAction $resolve): RedirectResponse
    {
        return $this->resolve($request, $refund, $resolve, RefundStatus::Approved, 'Refund disetujui dan akses dicabut.');
    }

    /**
     * Reject a refund.
     */
    public function reject(Request $request, RefundRequest $refund, ResolveRefundAction $resolve): RedirectResponse
    {
        return $this->resolve($request, $refund, $resolve, RefundStatus::Rejected, 'Refund ditolak.');
    }

    private function resolve(Request $request, RefundRequest $refund, ResolveRefundAction $resolve, RefundStatus $decision, string $message): RedirectResponse
    {
        $validated = $request->validate([
            'admin_note' => [$decision === RefundStatus::Rejected ? 'required' : 'nullable', 'string', 'max:1000'],
        ], attributes: ['admin_note' => 'catatan']);

        $resolve->handle($refund, $request->user(), $decision, $validated['admin_note'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
