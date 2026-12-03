<?php

namespace App\Http\Requests\Admin;

use App\Concerns\FormatsRupiah;
use App\Models\AiTopUpPackage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveAiTopUpPackageRequest extends FormRequest
{
    use FormatsRupiah;

    private const int MIN_PRICE = 1000;

    private const int MAX_PRICE = 100000000;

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
        $package = $this->route('aiTopUpPackage');

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('ai_top_up_packages', 'slug')->ignore($package instanceof AiTopUpPackage ? $package->id : null)],
            'description' => ['nullable', 'string', 'max:500'],
            'tokens' => ['required', 'integer', 'min:1', 'max:1000000'],
            'price' => ['required', 'integer', 'min:'.self::MIN_PRICE, 'max:'.self::MAX_PRICE],
            'compare_at_price' => ['nullable', 'integer', 'gt:price', 'max:'.self::MAX_PRICE],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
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
            'price.min' => 'Kolom :attribute harus minimal '.$this->rupiah(self::MIN_PRICE).'.',
            'price.max' => 'Kolom :attribute tidak boleh lebih dari '.$this->rupiah(self::MAX_PRICE).'.',
            'compare_at_price.gt' => 'Kolom :attribute harus lebih dari '.$this->rupiah($this->integer('price')).'.',
            'compare_at_price.max' => 'Kolom :attribute tidak boleh lebih dari '.$this->rupiah(self::MAX_PRICE).'.',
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
            'name' => 'nama paket',
            'tokens' => 'jumlah token',
            'price' => 'harga',
            'compare_at_price' => 'harga coret',
            'sort_order' => 'urutan',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
