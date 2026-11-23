<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveMembershipPlanRequest;
use App\Models\MembershipPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MembershipPlanController extends Controller
{
    use ValidatesListFilters;

    /**
     * List membership plans.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['name', 'price', 'sort_order', 'orders_count']);

        $plans = MembershipPlan::query()
            ->withCount('orders')
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('name', $this->likePattern($search)))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('sort_order')->orderBy('price'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (MembershipPlan $plan): array => [...$this->planData($plan), 'orders_count' => (int) $plan->getAttribute('orders_count')]);

        return Inertia::render('admin/plans/index', ['plans' => $plans, 'filters' => $filters, 'pageSizes' => $this->pageSizes()]);
    }

    /**
     * Show the form for creating a plan.
     */
    public function create(): Response
    {
        return Inertia::render('admin/plans/create');
    }

    /**
     * Store a new plan.
     */
    public function store(SaveMembershipPlanRequest $request): RedirectResponse
    {
        $plan = MembershipPlan::query()->create([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paket dibuat.']);

        return to_route('admin.plans.edit', $plan);
    }

    /**
     * Show the form for editing a plan.
     */
    public function edit(MembershipPlan $plan): Response
    {
        return Inertia::render('admin/plans/edit', ['plan' => $this->planData($plan)]);
    }

    /**
     * Update a plan. Existing orders keep the price they were created with.
     */
    public function update(SaveMembershipPlanRequest $request, MembershipPlan $plan): RedirectResponse
    {
        $plan->update([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paket disimpan.']);

        return to_route('admin.plans.edit', $plan);
    }

    /**
     * Delete a plan that has never been ordered.
     */
    public function destroy(MembershipPlan $plan): RedirectResponse
    {
        if ($plan->orders()->exists() || $plan->memberships()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Paket sudah pernah dibeli. Nonaktifkan saja.']);

            return back();
        }

        $plan->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paket dihapus.']);

        return to_route('admin.plans.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function planData(MembershipPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'slug' => $plan->slug,
            'description' => $plan->description,
            'price' => $plan->price,
            'compare_at_price' => $plan->compare_at_price,
            'seats' => $plan->seats,
            'duration_days' => $plan->duration_days,
            'sort_order' => $plan->sort_order,
            'is_active' => $plan->is_active,
        ];
    }
}
