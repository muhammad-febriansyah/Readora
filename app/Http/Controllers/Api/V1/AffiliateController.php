<?php

namespace App\Http\Controllers\Api\V1;

use App\Concerns\FormatsRupiah;
use App\Enums\AffiliateStatus;
use App\Enums\WithdrawalStatus;
use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use App\Models\WithdrawalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AffiliateController extends Controller
{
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
    public function apply(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasVerifiedEmail(), 403, __('Verifikasi email dulu.'));

        $affiliate = Affiliate::query()->firstOrCreate(['user_id' => $request->user()->id], [
            'code' => $this->uniqueCode(),
            'status' => AffiliateStatus::Pending,
        ]);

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
            'minimum_withdrawal' => Affiliate::MINIMUM_WITHDRAWAL,
            'withdrawals' => $affiliate->withdrawals()
                ->latest()
                ->limit(20)
                ->get(['id', 'amount', 'bank_name', 'status', 'admin_note', 'created_at'])
                ->map(fn (WithdrawalRequest $withdrawal): array => $this->withdrawalData($withdrawal))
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

    private function uniqueCode(): string
    {
        do {
            $code = 'R'.Str::upper(Str::random(7));
        } while (Affiliate::query()->where('code', $code)->exists());

        return $code;
    }
}
