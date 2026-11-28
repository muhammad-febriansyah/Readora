<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookAccessLevel;
use App\Enums\BookStatus;
use App\Enums\ContentLocale;
use App\Models\Book;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveBookRequest extends FormRequest
{
    private const array TIERS = ['iconic', 'mainstream', 'hidden_gem', 'underrated'];

    private const array TRANSLATABLE_CONTENT_FIELDS = ['overview', 'learning_points', 'target_readers', 'author_bio', 'tags'];

    public const int MAX_RELATED_BOOKS = 6;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('books', 'slug')->ignore($this->book())],
            'author' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'sub_category_id' => ['nullable', 'integer', Rule::exists('sub_categories', 'id')->where('category_id', $this->integer('category_id'))],
            'tier' => ['nullable', Rule::in(self::TIERS)],
            'status' => ['required', Rule::enum(BookStatus::class)],
            'access_level' => ['required', Rule::enum(BookAccessLevel::class)],
            'is_featured' => ['boolean'],
            'is_popular' => ['boolean'],
            'rating' => ['nullable', 'numeric', 'between:0,5'],
            'rating_count' => ['nullable', 'integer', 'min:0'],
            'cover' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_cover' => ['boolean'],
            'translations' => ['required', 'array:'.implode(',', ContentLocale::values())],
            'translations.*' => ['array:title,overview,learning_points,target_readers,author_bio,tags'],
            'translations.*.title' => ['nullable', 'string', 'max:255'],
            'translations.*.overview' => ['nullable', 'string', 'max:2000'],
            'translations.*.learning_points' => ['nullable', 'string', 'max:5000'],
            'translations.*.target_readers' => ['nullable', 'string', 'max:5000'],
            'translations.*.author_bio' => ['nullable', 'string', 'max:2000'],
            'translations.*.tags' => ['nullable', 'string', 'max:500'],
            'related_book_ids' => ['nullable', 'array', 'max:'.self::MAX_RELATED_BOOKS],
            'related_book_ids.*' => ['integer', 'distinct', Rule::exists('books', 'id'), Rule::notIn(array_filter([$this->book()?->id]))],
        ];
    }

    /**
     * Get the validation callables that run after the base rules.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validateTranslations($validator);
                $this->validatePublishing($validator);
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
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
            'related_book_ids.max' => 'Pilih maksimal '.self::MAX_RELATED_BOOKS.' buku terkait.',
            'related_book_ids.*.not_in' => 'Buku tidak bisa terkait dengan dirinya sendiri.',
            'related_book_ids.*.exists' => 'Buku terkait tidak ditemukan.',
            'related_book_ids.*.distinct' => 'Buku terkait tidak boleh dipilih dua kali.',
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
            'slug' => 'slug',
            'author' => 'penulis',
            'category_id' => 'kategori',
            'sub_category_id' => 'subkategori',
            'tier' => 'tier',
            'status' => 'status',
            'access_level' => 'akses',
            'rating' => 'rating',
            'rating_count' => 'jumlah rating',
            'cover' => 'cover',
            'translations.*.title' => 'judul',
            'translations.*.overview' => 'ringkasan singkat',
            'translations.*.learning_points' => 'poin belajar',
            'translations.*.target_readers' => 'target pembaca',
            'translations.*.author_bio' => 'bio penulis',
            'translations.*.tags' => 'tag',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'is_popular' => $this->boolean('is_popular'),
            'remove_cover' => $this->boolean('remove_cover'),
            'related_book_ids' => $this->input('related_book_ids', []),
        ]);
    }

    private function book(): ?Book
    {
        $book = $this->route('book');

        return $book instanceof Book ? $book : null;
    }

    private function validateTranslations(Validator $validator): void
    {
        $translations = (array) $this->input('translations', []);
        $hasTitle = false;
        $existingLocales = $this->book()?->translations()->pluck('locale')->map->value->all() ?? [];

        foreach ($translations as $locale => $translation) {
            if (filled($translation['title'] ?? null)) {
                $hasTitle = true;

                continue;
            }

            $hasContent = collect(self::TRANSLATABLE_CONTENT_FIELDS)->contains(fn (string $field): bool => filled($translation[$field] ?? null));

            if ($hasContent || in_array($locale, $existingLocales, true)) {
                $validator->errors()->add("translations.{$locale}.title", 'Judul wajib diisi untuk bahasa ini.');
            }
        }

        if (! $hasTitle) {
            $validator->errors()->add('translations', 'Isi judul minimal untuk satu bahasa.');
        }
    }

    private function validatePublishing(Validator $validator): void
    {
        if ($this->input('status') !== BookStatus::Published->value) {
            return;
        }

        if (! $this->book()?->hasPublishedSummary()) {
            $validator->errors()->add('status', 'Terbitkan minimal satu ringkasan sebelum menerbitkan buku.');
        }
    }
}
