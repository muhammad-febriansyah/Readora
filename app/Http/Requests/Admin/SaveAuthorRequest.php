<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentLocale;
use App\Models\Author;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveAuthorRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255', 'not_regex:/[,&]/u'],
            'photo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_photo' => ['boolean'],
            'translations' => ['nullable', 'array:'.implode(',', ContentLocale::values())],
            'translations.*' => ['array:bio'],
            'translations.*.bio' => ['nullable', 'string', 'max:2000'],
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
                if ($validator->errors()->has('name')) {
                    return;
                }

                $author = $this->route('author');
                $isTaken = Author::query()
                    ->where('slug', Author::slugFor((string) $this->input('name')))
                    ->when($author instanceof Author, fn ($query) => $query->whereKeyNot($author->id))
                    ->exists();

                if ($isTaken) {
                    $validator->errors()->add('name', 'Penulis dengan nama ini sudah ada.');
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
        return ['name.not_regex' => 'Isi satu nama penulis, tanpa koma atau tanda &.'];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama penulis',
            'photo' => 'foto',
            'translations.*.bio' => 'bio',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['remove_photo' => $this->boolean('remove_photo')]);
    }
}
