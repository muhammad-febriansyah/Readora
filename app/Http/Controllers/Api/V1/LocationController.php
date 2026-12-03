<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The place the reader uses the app in, sent by the phone after the reader allowed location.
 */
class LocationController extends Controller
{
    /**
     * Keep the newest place names. At least one of them must be filled.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'city' => ['nullable', 'string', 'max:120', 'required_without_all:province,country'],
            'province' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2', 'alpha'],
        ]);

        $request->user()->location()->updateOrCreate([], [
            'city' => $this->clean($validated['city'] ?? null),
            'province' => $this->clean($validated['province'] ?? null),
            'country' => $this->clean($validated['country'] ?? null),
            'country_code' => isset($validated['country_code']) ? strtoupper($validated['country_code']) : null,
        ]);

        return response()->json(['message' => __('Lokasi disimpan.')]);
    }

    /**
     * Forget the reader's place.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->location()->delete();

        return response()->json(['message' => __('Lokasi dihapus.')]);
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : $value;
    }
}
