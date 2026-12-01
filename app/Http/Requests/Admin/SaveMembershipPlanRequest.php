<?php

namespace App\Http\Requests\Admin;

use App\Concerns\FormatsRupiah;
use App\Models\MembershipPlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveMembershipPlanRequest extends FormRequest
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
        $plan = $this->route('plan');

        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('membership_plans', 'slug')->ignore($plan instanceof MembershipPlan ? $plan->id : null)],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:'.self::MIN_PRICE, 'max:'.self::MAX_PRICE],
            'compare_at_price' => ['nullable', 'integer', 'gt:price', 'max:'.self::MAX_PRICE],
            'seats' => ['required', 'integer', 'min:1', 'max:10'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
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
            'price' => 'harga',
            'compare_at_price' => 'harga coret',
            'seats' => 'jumlah akun',
            'duration_days' => 'durasi',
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
