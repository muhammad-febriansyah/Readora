<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiFeature;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAiTopUpPackageRequest;
use App\Models\AiTopUpPackage;
use App\Services\Ai\AiTokenCosts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AiTopUpPackageController extends Controller
{
    use ValidatesListFilters;

    public function __construct(private AiTokenCosts $tokenCosts) {}

    /**
     * List AI top-up packages with the token cost of every AI feature.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['name', 'tokens', 'price', 'sort_order']);

        $packages = AiTopUpPackage::query()
            ->when($filters['search'], fn ($query, string $search) => $query->whereLike('name', $this->likePattern($search)))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('sort_order')->orderBy('price')->orderBy('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (AiTopUpPackage $package): array => $this->packageData($package));

        return Inertia::render('admin/ai-top-ups/index', [
            'packages' => $packages,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
            'features' => $this->featureData(),
        ]);
    }

    /**
     * Show the form for creating a package.
     */
    public function create(): Response
    {
        return Inertia::render('admin/ai-top-ups/form', ['package' => null, 'features' => $this->featureData()]);
    }

    /**
     * Store a new package.
     */
    public function store(SaveAiTopUpPackageRequest $request): RedirectResponse
    {
        AiTopUpPackage::query()->create([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paket top up dibuat.']);

        return to_route('admin.ai-top-ups.index');
    }

    /**
     * Show the form for editing a package.
     */
    public function edit(AiTopUpPackage $aiTopUpPackage): Response
    {
        return Inertia::render('admin/ai-top-ups/form', ['package' => $this->packageData($aiTopUpPackage), 'features' => $this->featureData()]);
    }

    /**
     * Update a package. Existing orders keep the price and tokens they were created with.
     */
    public function update(SaveAiTopUpPackageRequest $request, AiTopUpPackage $aiTopUpPackage): RedirectResponse
    {
        $aiTopUpPackage->update([...$request->validated(), 'sort_order' => $request->integer('sort_order')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paket top up disimpan.']);

        return to_route('admin.ai-top-ups.index');
    }

    /**
     * Delete a package that has never been ordered.
     */
    public function destroy(AiTopUpPackage $aiTopUpPackage): RedirectResponse
    {
        if ($aiTopUpPackage->orders()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Paket sudah pernah dibeli. Nonaktifkan saja.']);

            return back();
        }

        $aiTopUpPackage->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paket top up dihapus.']);

        return to_route('admin.ai-top-ups.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function packageData(AiTopUpPackage $package): array
    {
        return [
            'id' => $package->id,
            'name' => $package->name,
            'slug' => $package->slug,
            'description' => $package->description,
            'tokens' => $package->tokens,
            'price' => $package->price,
            'compare_at_price' => $package->compare_at_price,
            'sort_order' => $package->sort_order,
            'is_active' => $package->is_active,
        ];
    }

    /**
     * @return list<array{key: string, label: string, description: string, cost: int}>
     */
    private function featureData(): array
    {
        $costs = $this->tokenCosts->all();

        return array_map(fn (AiFeature $feature): array => [
            'key' => $feature->value,
            'label' => $feature->label(),
            'description' => $feature->description(),
            'cost' => $costs[$feature->value],
        ], AiFeature::cases());
    }
}
