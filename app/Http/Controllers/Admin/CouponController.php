<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    use ValidatesListFilters;

    /**
     * List coupons.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['code', 'value', 'redeemed_count', 'expires_at']);

        $coupons = Coupon::query()
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('code', $this->likePattern($search)))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->latest()->latest('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Coupon $coupon): array => $this->couponData($coupon));

        return Inertia::render('admin/coupons/index', ['coupons' => $coupons, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Show the form for creating a coupon.
     */
    public function create(): Response
    {
        return Inertia::render('admin/coupons/create');
    }

    /**
     * Store a new coupon.
     */
    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kupon dibuat.']);

        return to_route('admin.coupons.edit', $coupon);
    }

    /**
     * Show the form for editing a coupon.
     */
    public function edit(Coupon $coupon): Response
    {
        return Inertia::render('admin/coupons/edit', ['coupon' => $this->couponData($coupon)]);
    }

    /**
     * Update a coupon.
     */
    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kupon disimpan.']);

        return to_route('admin.coupons.edit', $coupon);
    }

    /**
     * Delete a coupon that no order used.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->orders()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Kupon sudah dipakai order. Nonaktifkan saja.']);

            return back();
        }

        $coupon->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kupon dihapus.']);

        return to_route('admin.coupons.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function couponData(Coupon $coupon): array
    {
        return [
            'id' => $coupon->id,
            'code' => $coupon->code,
            'type' => $coupon->type->value,
            'value' => $coupon->value,
            'max_redemptions' => $coupon->max_redemptions,
            'redeemed_count' => $coupon->redeemed_count,
            'starts_at' => $coupon->starts_at?->format('Y-m-d\TH:i'),
            'expires_at' => $coupon->expires_at?->format('Y-m-d\TH:i'),
            'is_active' => $coupon->is_active,
            'is_redeemable' => $coupon->isRedeemable(),
        ];
    }
}
