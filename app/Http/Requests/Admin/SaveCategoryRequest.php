<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentLocale;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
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
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($category instanceof Category ? $category->id : null)],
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
            'name' => 'nama kategori',
            'translations.*.name' => 'nama terjemahan',
            'translations.*.description' => 'deskripsi',
        ];
    }
}
