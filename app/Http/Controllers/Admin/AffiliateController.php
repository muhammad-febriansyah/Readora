<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AffiliateStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\WithdrawalRequest;
use App\Services\AffiliateCommission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AffiliateController extends Controller
{
    use ValidatesListFilters;

    /**
     * List affiliates with their earnings.
     */
    public function index(Request $request, AffiliateCommission $commission): Response
    {
        $filters = $this->listFilters($request, ['code', 'created_at', 'earned_total'], [
            'status' => ['nullable', Rule::enum(AffiliateStatus::class)],
        ]);

        $affiliates = Affiliate::query()
            ->with('user:id,name,email')
            ->withCount(['conversions as conversions_count' => fn ($query) => $query->where('status', 'earned')])
            ->withSum(['conversions as earned_total' => fn ($query) => $query->where('status', 'earned')], 'commission')
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query
                    ->whereLike('code', $pattern)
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
            ->through(fn (Affiliate $affiliate): array => [
                'id' => $affiliate->id,
                'code' => $affiliate->code,
                'user' => $affiliate->user === null ? null : ['id' => $affiliate->user->id, 'name' => $affiliate->user->name, 'email' => $affiliate->user->email],
                'commission_percent' => $affiliate->commission_percent,
                'status' => $affiliate->status->value,
                'conversions_count' => (int) $affiliate->getAttribute('conversions_count'),
                'earned_total' => (int) $affiliate->getAttribute('earned_total'),
            ]);

        return Inertia::render('admin/affiliates/index', [
            'affiliates' => $affiliates,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
            'defaultCommission' => $commission->default(),
            'affiliateCount' => Affiliate::query()->count(),
        ]);
    }

    /**
     * Change an affiliate's status and commission.
     */
    public function update(Request $request, Affiliate $affiliate): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(AffiliateStatus::class)],
            'commission_percent' => ['required', 'integer', 'between:'.AffiliateCommission::MIN_PERCENT.','.AffiliateCommission::MAX_PERCENT],
        ], attributes: ['commission_percent' => 'komisi']);

        if ($affiliate->user_id === null && $validated['status'] !== AffiliateStatus::Suspended->value) {
            throw ValidationException::withMessages(['status' => 'Akun pemilik sudah dihapus, afiliasi ini tidak bisa diaktifkan.']);
        }

        $affiliate->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Afiliasi disimpan.']);

        return back();
    }

    /**
     * Set one commission for every affiliate and for those who join later.
     */
    public function updateCommission(Request $request, AffiliateCommission $commission): RedirectResponse
    {
        $validated = $request->validate([
            'commission_percent' => ['required', 'integer', 'between:'.AffiliateCommission::MIN_PERCENT.','.AffiliateCommission::MAX_PERCENT],
        ], attributes: ['commission_percent' => 'komisi']);

        $changed = $commission->applyToAll((int) $validated['commission_percent']);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Komisi semua afiliasi jadi {$validated['commission_percent']}%. {$changed} afiliasi diperbarui."]);

        return back();
    }

    /**
     * List payout requests.
     */
    public function withdrawals(Request $request): Response
    {
        $filters = $this->listFilters($request, ['amount', 'created_at'], [
            'status' => ['nullable', Rule::enum(WithdrawalStatus::class)],
        ]);

        $withdrawals = WithdrawalRequest::query()
            ->with(['affiliate:id,user_id,code', 'affiliate.user:id,name,email'])
            ->when($filters['search'], fn ($query, string $search) => $query->whereHas('affiliate', fn ($query) => $query
                ->whereLike('code', $this->likePattern($search))
                ->orWhereRelation('user', 'email', 'like', $this->likePattern($search))))
            ->when($filters['status'], fn ($query, string $status) => $query->where('status', $status))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (WithdrawalRequest $withdrawal): array => [
                'id' => $withdrawal->id,
                'affiliate' => ['code' => $withdrawal->affiliate->code, 'name' => $withdrawal->affiliate->user->name ?? 'Akun dihapus', 'email' => $withdrawal->affiliate->user?->email],
                'amount' => $withdrawal->amount,
                'bank_name' => $withdrawal->bank_name,
                'account_number' => $withdrawal->status === WithdrawalStatus::Pending ? $withdrawal->account_number : '••••'.substr($withdrawal->account_number, -4),
                'account_holder' => $withdrawal->account_holder,
                'status' => $withdrawal->status->value,
                'admin_note' => $withdrawal->admin_note,
                'created_at' => $withdrawal->created_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/withdrawals/index', ['withdrawals' => $withdrawals, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Record a payout decision after any manual transfer.
     */
    public function resolveWithdrawal(Request $request, WithdrawalRequest $withdrawal): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([WithdrawalStatus::Paid->value, WithdrawalStatus::Rejected->value])],
            'admin_note' => [Rule::requiredIf($request->input('status') === WithdrawalStatus::Rejected->value), 'nullable', 'string', 'max:500'],
        ], attributes: ['admin_note' => 'catatan']);

        DB::transaction(function () use ($request, $withdrawal, $validated): void {
            $lockedWithdrawal = WithdrawalRequest::query()->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if ($lockedWithdrawal->status !== WithdrawalStatus::Pending) {
                throw ValidationException::withMessages(['status' => 'Penarikan ini sudah diproses.']);
            }

            $lockedWithdrawal->update([
                'status' => $validated['status'],
                'admin_note' => $validated['admin_note'] ?? null,
                'processed_by' => $request->user()->id,
                'processed_at' => now(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Penarikan diperbarui.']);

        return back();
    }
}
