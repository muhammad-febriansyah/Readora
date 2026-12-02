<?php

namespace App\Http\Controllers\Api\V1;

use App\Concerns\FormatsRupiah;
use App\Enums\AffiliateStatus;
use App\Enums\RefundStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\ReferralConversion;
use App\Models\WithdrawalRequest;
use App\Services\AffiliateCommission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AffiliateController extends Controller
{
    private const int HISTORY_LIMIT = 30;

    use FormatsRupiah;

    /**
     * Show the member's affiliate account.
     */
    public function show(Request $request): JsonResponse
    {
        $affiliate = Affiliate::query()->where('user_id', $request->user()->id)->first();

        return response()->json(['data' => $affiliate === null ? null : $this->affiliateData($affiliate)]);
    }

    /**
     * Apply to become an affiliate. An admin must approve it.
     */
    public function apply(Request $request, AffiliateCommission $commission): JsonResponse
    {
        abort_unless($request->user()->hasVerifiedEmail(), 403, __('Verifikasi email dulu.'));

        $request->validate(['accept_terms' => ['accepted']], ['accept_terms.accepted' => __('Setujui aturan afiliasi dulu.')]);

        $affiliate = Affiliate::query()->firstOrCreate(['user_id' => $request->user()->id], [
            'code' => $this->uniqueCode(),
            'commission_percent' => $commission->default(),
            'status' => AffiliateStatus::Pending,
            'terms_accepted_at' => now(),
        ]);

        // Affiliates from before the rules existed agree to them now.
        if ($affiliate->terms_accepted_at === null) {
            $affiliate->update(['terms_accepted_at' => now()]);
        }

        return response()->json(['data' => $this->affiliateData($affiliate->refresh())], 201);
    }

    /**
     * Request a payout from the available balance.
     */
    public function withdraw(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:'.Affiliate::MINIMUM_WITHDRAWAL],
            'bank_name' => ['required', 'string', 'max:60'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{6,24}$/'],
            'account_holder' => ['required', 'string', 'max:120'],
        ], ['amount.min' => __('Penarikan minimal :amount.', ['amount' => $this->rupiah(Affiliate::MINIMUM_WITHDRAWAL)])]);

        $withdrawal = DB::transaction(function () use ($request, $validated): WithdrawalRequest {
            $affiliate = Affiliate::query()->where('user_id', $request->user()->id)->lockForUpdate()->first();

            if ($affiliate === null || $affiliate->status !== AffiliateStatus::Active) {
                throw ValidationException::withMessages(['amount' => __('Akun afiliasi belum aktif.')]);
            }

            if ($validated['amount'] > $affiliate->availableBalance()) {
                throw ValidationException::withMessages(['amount' => __('Saldo tidak cukup.')]);
            }

            return $affiliate->withdrawals()->create([...$validated, 'status' => WithdrawalStatus::Pending]);
        });

        return response()->json(['data' => $this->withdrawalData($withdrawal)], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function affiliateData(Affiliate $affiliate): array
    {
        return [
            'code' => $affiliate->code,
            'status' => $affiliate->status->value,
            'commission_percent' => $affiliate->commission_percent,
            'conversions_count' => $affiliate->conversions()->where('status', 'earned')->count(),
            'total_earned' => (int) $affiliate->conversions()->where('status', 'earned')->sum('commission'),
            'available_balance' => $affiliate->availableBalance(),
            'pending_balance' => $affiliate->pendingBalance(),
            'next_release_at' => $this->nextRelease($affiliate),
            'withdrawn_total' => (int) $affiliate->withdrawals()->where('status', WithdrawalStatus::Paid)->sum('amount'),
            'minimum_withdrawal' => Affiliate::MINIMUM_WITHDRAWAL,
            'withdrawals' => $affiliate->withdrawals()
                ->latest()
                ->limit(self::HISTORY_LIMIT)
                ->get(['id', 'amount', 'bank_name', 'status', 'admin_note', 'created_at'])
                ->map(fn (WithdrawalRequest $withdrawal): array => $this->withdrawalData($withdrawal))
                ->values(),
            'sales' => $affiliate->conversions()
                ->with(['order:id,membership_plan_id,ai_top_up_package_id', 'order.plan:id,name', 'order.aiTopUpPackage:id,name'])
                ->withExists(['refundRequests as is_on_hold' => fn ($query) => $query->where('refund_requests.status', RefundStatus::Pending)])
                ->latest()
                ->latest('id')
                ->limit(self::HISTORY_LIMIT)
                ->get()
                ->map(fn (ReferralConversion $sale): array => [
                    'id' => $sale->id,
                    // What was bought, never who bought it.
                    'product' => $sale->order->plan->name ?? $sale->order->aiTopUpPackage->name ?? null,
                    'commission' => $sale->commission,
                    'status' => match (true) {
                        $sale->status !== 'earned' => 'reversed',
                        (bool) $sale->getAttribute('is_on_hold') => 'on_hold',
                        $sale->available_at->isFuture() => 'waiting',
                        default => 'available',
                    },
                    'available_at' => $sale->available_at->toIso8601String(),
                    'created_at' => $sale->created_at?->toIso8601String(),
                ])
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function withdrawalData(WithdrawalRequest $withdrawal): array
    {
        return [
            'id' => $withdrawal->id,
            'amount' => $withdrawal->amount,
            'bank_name' => $withdrawal->bank_name,
            'status' => $withdrawal->status->value,
            'admin_note' => $withdrawal->admin_note,
            'created_at' => $withdrawal->created_at?->toIso8601String(),
        ];
    }

    /**
     * When the next waiting commission can be withdrawn.
     */
    private function nextRelease(Affiliate $affiliate): ?string
    {
        $next = $affiliate->conversions()->where('status', 'earned')->where('available_at', '>', now())->orderBy('available_at')->value('available_at');

        return $next === null ? null : Carbon::parse($next)->toIso8601String();
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'R'.Str::upper(Str::random(7));
        } while (Affiliate::query()->where('code', $code)->exists());

        return $code;
    }
}
