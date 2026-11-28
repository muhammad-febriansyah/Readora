<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentLocale;
use App\Enums\FaqCategory;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Testimonial;
use App\Services\ContentLocaleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarketingController extends Controller
{
    /**
     * Active testimonials in the requested language.
     */
    public function testimonials(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $locale = $locales->resolve($request);

        $testimonials = Testimonial::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $testimonials->map(fn (Testimonial $testimonial): array => [
            'id' => $testimonial->id,
            'name' => $testimonial->name,
            'role' => $this->localized($testimonial->role ?? [], $locale),
            'quote' => $this->localized($testimonial->quote, $locale),
            'avatar_url' => $testimonial->avatar_url,
            'rating' => $testimonial->rating,
        ])->values(), 'locale' => $locale->value]);
    }

    /**
     * Active FAQs in the requested language, optionally for one category.
     */
    public function faqs(Request $request, ContentLocaleResolver $locales): JsonResponse
    {
        $validated = $request->validate(['category' => ['nullable', Rule::enum(FaqCategory::class)]]);
        $locale = $locales->resolve($request);

        $faqs = Faq::query()
            ->where('is_active', true)
            ->when($validated['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $faqs->map(fn (Faq $faq): array => [
            'id' => $faq->id,
            'category' => $faq->category->value,
            'question' => $this->localized($faq->question, $locale),
            'answer' => $this->localized($faq->answer, $locale),
        ])->values(), 'locale' => $locale->value]);
    }

    /**
     * The value in the language, falling back to the first filled language.
     *
     * @param  array<string, string|null>  $values
     */
    private function localized(array $values, ContentLocale $locale): ?string
    {
        return $values[$locale->value] ?? collect($values)->filter()->first();
    }
}
