<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Get the validation rules for optional contact details.
     *
     * @return array<string, array<int, string>>
     */
    protected function contactRules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Get the validation rules for an avatar upload. SVG is excluded because it can carry scripts.
     *
     * @return array<int, string>
     */
    protected function avatarRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'];
    }

    /**
     * Get the messages for contact and avatar validation.
     *
     * @return array<string, string>
     */
    protected function contactMessages(): array
    {
        return [
            'phone.regex' => __('Nomor telepon harus 8 sampai 15 angka, boleh diawali +.'),
            'address.max' => __('Alamat maksimal 500 karakter.'),
            'avatar.required' => __('Pilih foto dulu.'),
            'avatar.image' => __('Avatar harus berupa gambar.'),
            'avatar.mimes' => __('Avatar harus JPG, PNG, atau WebP.'),
            'avatar.max' => __('Ukuran avatar maksimal 2 MB.'),
            'avatar.dimensions' => __('Dimensi avatar maksimal 4096 x 4096 piksel.'),
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }
}
