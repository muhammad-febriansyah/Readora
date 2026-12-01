<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiTopUpPackage;
use App\Services\Ai\AiTokenCosts;
use App\Services\CatalogCache;
use Illuminate\Http\JsonResponse;

class AiTopUpController extends Controller
{
    /**
     * Active AI top-up packages and the tokens each AI feature deducts.
     */
    public function __invoke(CatalogCache $catalogCache, AiTokenCosts $tokenCosts): JsonResponse
    {
        $packages = $catalogCache->remember('api-ai-top-ups', fn (): array => AiTopUpPackage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('price')
            ->orderBy('id')
            ->get()
            ->map(fn (AiTopUpPackage $package): array => [
                'slug' => $package->slug,
                'name' => $package->name,
                'description' => $package->description,
                'tokens' => $package->tokens,
                'price' => $package->price,
                'compare_at_price' => $package->compare_at_price,
                'currency' => 'IDR',
            ])
            ->values()
            ->all());

        return response()->json([
            'data' => $packages,
            'meta' => ['token_costs' => $tokenCosts->all()],
        ]);
    }
}
