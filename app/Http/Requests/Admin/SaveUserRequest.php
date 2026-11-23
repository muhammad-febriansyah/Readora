<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Determine if the user is authorized to make this request.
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
        $managedUser = $this->managedUser();
        $sharedRules = [
            ...$this->profileRules($managedUser?->id),
            ...$this->contactRules(),
            'avatar' => ['nullable', ...$this->avatarRules()],
            'remove_avatar' => ['nullable', 'boolean'],
        ];

        if ($this->isEditingOwnAccount()) {
            return [
                ...$sharedRules,
                'role' => ['prohibited'],
                'is_verified' => ['prohibited'],
                'password' => ['prohibited'],
            ];
        }

        return [
            ...$sharedRules,
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_verified' => ['boolean'],
            'password' => $managedUser === null ? $this->passwordRules() : ['nullable', 'string', Password::default(), 'confirmed'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->contactMessages();
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'phone' => 'nomor telepon',
            'address' => 'alamat',
            'role' => 'role',
            'password' => 'kata sandi',
        ];
    }

    public function isEditingOwnAccount(): bool
    {
        return $this->managedUser()?->is($this->user()) ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->isEditingOwnAccount()) {
            $this->merge(['is_verified' => $this->boolean('is_verified')]);
        }
    }

    private function managedUser(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
