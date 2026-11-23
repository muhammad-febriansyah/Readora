<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentLocale;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSubCategoryRequest extends FormRequest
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
        /** @var Category $category */
        $category = $this->route('category');
        $subCategory = $this->route('sub_category');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('sub_categories', 'name')
                    ->where('category_id', $category->id)
                    ->ignore($subCategory instanceof SubCategory ? $subCategory->id : null),
            ],
            'translations' => ['nullable', 'array:'.implode(',', ContentLocale::values())],
            'translations.*' => ['array:name,description'],
            'translations.*.name' => ['nullable', 'required_with:translations.*.description', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:1000'],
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
            'name' => 'nama subkategori',
            'translations.*.name' => 'nama terjemahan',
            'translations.*.description' => 'deskripsi',
        ];
    }
}
