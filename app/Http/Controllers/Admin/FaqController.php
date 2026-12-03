<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentLocale;
use App\Enums\FaqCategory;
use App\Http\Controllers\Admin\Concerns\ValidatesListFilters;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FaqController extends Controller
{
    use ValidatesListFilters;

    /**
     * List FAQs.
     */
    public function index(Request $request): Response
    {
        $filters = $this->listFilters($request, ['sort_order', 'created_at'], [
            'category' => ['nullable', Rule::enum(FaqCategory::class)],
        ]);

        $faqs = Faq::query()
            ->when($filters['search'], function ($query, string $search): void {
                $pattern = $this->likePattern($search);

                $query->where(fn ($query) => $query->whereLike('question', $pattern)->orWhereLike('answer', $pattern));
            })
            ->when($filters['category'], fn ($query, string $category) => $query->where('category', $category))
            ->when(
                $filters['sort'],
                fn ($query, string $sort) => $query->orderBy($sort, $filters['direction'])->orderBy('id'),
                fn ($query) => $query->orderBy('category')->orderBy('sort_order')->orderBy('id'),
            )
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Faq $faq): array => $this->faqData($faq));

        return Inertia::render('admin/faqs/index', [
            'faqs' => $faqs,
            'filters' => $filters,
            'pageSizes' => $this->pageSizes(),
            'categories' => FaqCategory::options(),
        ]);
    }

    /**
     * Show the form for creating a FAQ.
     */
    public function create(): Response
    {
        return Inertia::render('admin/faqs/form', ['faq' => null, 'locales' => $this->localeOptions(), 'categories' => FaqCategory::options()]);
    }

    /**
     * Store a FAQ.
     */
    public function store(Request $request): RedirectResponse
    {
        $faq = new Faq;
        $this->save($faq, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'FAQ dibuat.']);

        return to_route('admin.faqs.edit', $faq);
    }

    /**
     * Show the form for editing a FAQ.
     */
    public function edit(Faq $faq): Response
    {
        return Inertia::render('admin/faqs/form', ['faq' => $this->faqData($faq), 'locales' => $this->localeOptions(), 'categories' => FaqCategory::options()]);
    }

    /**
     * Update a FAQ.
     */
    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $this->save($faq, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'FAQ disimpan.']);

        return to_route('admin.faqs.edit', $faq);
    }

    /**
     * Delete a FAQ.
     */
    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'FAQ dihapus.']);

        return to_route('admin.faqs.index');
    }

    private function save(Faq $faq, Request $request): void
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $locales = implode(',', ContentLocale::values());
        $localizedRules = [];

        foreach (ContentLocale::values() as $locale) {
            $localizedRules["question.{$locale}"] = ['nullable', "required_with:answer.{$locale}", 'string', 'max:255'];
            $localizedRules["answer.{$locale}"] = ['nullable', "required_with:question.{$locale}", 'string', 'max:3000'];
        }

        $localizedRules['question.id'][] = 'required_without_all:question.en,question.ms';

        $validated = $request->validate([
            'category' => ['required', Rule::enum(FaqCategory::class)],
            'question' => ['required', "array:{$locales}"],
            'answer' => ['required', "array:{$locales}"],
            ...$localizedRules,
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'question.id.required_without_all' => 'Isi pertanyaan minimal dalam satu bahasa.',
            'question.*.required_with' => 'Pertanyaan wajib diisi bila jawaban diisi.',
            'answer.*.required_with' => 'Jawaban wajib diisi bila pertanyaan diisi.',
        ], ['category' => 'kategori', 'question.*' => 'pertanyaan', 'answer.*' => 'jawaban', 'sort_order' => 'urutan']);

        $faq->fill([
            'category' => $validated['category'],
            'question' => array_filter($validated['question']),
            'answer' => array_filter($validated['answer']),
            'is_active' => $validated['is_active'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function faqData(Faq $faq): array
    {
        return [
            'id' => $faq->id,
            'category' => ['value' => $faq->category->value, 'label' => $faq->category->label()],
            'question' => (object) $faq->question,
            'answer' => (object) $faq->answer,
            'display_question' => collect($faq->question)->filter()->first(),
            'is_active' => $faq->is_active,
            'sort_order' => $faq->sort_order,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function localeOptions(): array
    {
        return array_map(
            fn (ContentLocale $locale): array => ['value' => $locale->value, 'label' => $locale->label()],
            ContentLocale::cases(),
        );
    }
}
