<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentLocale;
use App\Enums\ContentPageType;
use App\Models\ContentPage;
use App\Services\HtmlSanitizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveContentPageRequest extends FormRequest
{
    /**
     * Admin access is enforced by the route middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var ContentPageType $type */
        $type = $this->route('type');
        $page = $this->route('contentPage');

        return [
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('content_pages', 'slug')->where('type', $type->value)->ignore($page instanceof ContentPage ? $page->id : null)],
            'cover' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_cover' => ['boolean'],
            'is_published' => ['boolean'],
            'translations' => ['required', 'array:'.implode(',', ContentLocale::values())],
            'translations.*' => ['array:title,excerpt,body'],
            'translations.*.title' => ['nullable', 'required_with:translations.*.body', 'string', 'max:255'],
            'translations.*.excerpt' => ['nullable', 'string', 'max:500'],
            'translations.*.body' => ['nullable', 'required_with:translations.*.title', 'string', 'max:200000'],
        ];
    }

    /**
     * Get the validation callables that run after the base rules.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasContent = collect((array) $this->input('translations'))->contains(fn (mixed $translation): bool => is_array($translation) && filled($translation['title'] ?? null));

                if ($this->boolean('is_published') && ! $hasContent) {
                    $validator->errors()->add('translations', 'Isi minimal satu bahasa sebelum menerbitkan.');
                }

                $page = $this->route('contentPage');

                if ($page instanceof ContentPage && $page->isRequired() && $this->input('slug') !== $page->slug) {
                    $validator->errors()->add('slug', 'Slug halaman legal tidak bisa diubah.');
                }
            },
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'Isi judul minimal dalam satu bahasa. Slug dibuat otomatis dari judul.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'translations.*.title' => 'judul',
            'translations.*.excerpt' => 'ringkasan',
            'translations.*.body' => 'isi',
            'cover' => 'gambar',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $firstTitle = collect((array) $this->input('translations'))->pluck('title')->filter()->first();

        $sanitizer = app(HtmlSanitizer::class);
        $translations = $this->input('translations');

        if (is_array($translations)) {
            foreach ($translations as $locale => $translation) {
                if (is_array($translation) && is_string($translation['body'] ?? null)) {
                    $translations[$locale]['body'] = $sanitizer->clean($translation['body']);
                }
            }
        }

        $this->merge([
            'translations' => $translations,
            'slug' => Str::slug((string) ($this->input('slug') ?: $firstTitle)),
            'remove_cover' => $this->boolean('remove_cover'),
            'is_published' => $this->boolean('is_published'),
        ]);
    }
}
