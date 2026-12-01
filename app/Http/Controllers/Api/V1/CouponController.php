<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\MembershipPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CouponController extends Controller
{
    /**
     * What a plan costs with a coupon, before anything is ordered.
     */
    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', Rule::exists('membership_plans', 'slug')->where('is_active', true)],
            'coupon' => ['required', 'string', 'max:40'],
        ]);

        $plan = MembershipPlan::query()->where('slug', $validated['plan'])->firstOrFail();
        $coupon = Coupon::query()->where('code', Str::upper(trim($validated['coupon'])))->first();

        if ($coupon === null || ! $coupon->isRedeemable()) {
            throw ValidationException::withMessages(['coupon' => __('Kupon tidak valid atau sudah habis.')]);
        }

        $discount = $coupon->discountFor($plan->price);

        return response()->json(['data' => [
            'code' => $coupon->code,
            'subtotal' => $plan->price,
            'discount' => $discount,
            'total' => $plan->price - $discount,
        ]]);
    }
}
