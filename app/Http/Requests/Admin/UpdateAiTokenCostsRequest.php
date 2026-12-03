<?php

namespace App\Http\Requests\Admin;

use App\Enums\AiFeature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAiTokenCostsRequest extends FormRequest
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
        $rules = [];

        foreach (AiFeature::charged() as $feature) {
            $rules[$feature->value] = ['required', 'integer', 'between:0,10000'];
        }

        return $rules;
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (AiFeature::charged() as $feature) {
            $attributes[$feature->value] = "potongan {$feature->label()}";
        }

        return $attributes;
    }
}
