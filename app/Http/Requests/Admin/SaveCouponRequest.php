<?php

namespace App\Http\Requests\Admin;

use App\Concerns\FormatsRupiah;
use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveCouponRequest extends FormRequest
{
    use FormatsRupiah;

    private const int MAX_AMOUNT = 100000000;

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
        $coupon = $this->route('coupon');

        return [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon instanceof Coupon ? $coupon->id : null)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'integer', 'min:1', Rule::when($this->input('type') === CouponType::Percent->value, 'max:100', 'max:'.self::MAX_AMOUNT)],
            'max_redemptions' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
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
        $isPercent = $this->input('type') === CouponType::Percent->value;

        return [
            'code.regex' => 'Kode hanya boleh huruf, angka, strip, dan garis bawah.',
            'value.min' => 'Kolom :attribute harus minimal '.($isPercent ? '1%' : $this->rupiah(1)).'.',
            'value.max' => 'Kolom :attribute tidak boleh lebih dari '.($isPercent ? '100%' : $this->rupiah(self::MAX_AMOUNT)).'.',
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
            'code' => 'kode',
            'type' => 'jenis',
            'value' => 'nilai',
            'max_redemptions' => 'batas pemakaian',
            'starts_at' => 'tanggal mulai',
            'expires_at' => 'tanggal berakhir',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
