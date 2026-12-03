<?php

namespace App\Http\Requests\Admin;

use App\Enums\SettingGroup;
use App\Enums\SummaryWritingStyle;
use App\Repositories\SettingRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSiteSettingsRequest extends FormRequest
{
    private const array LOCALES = ['id', 'en', 'ms'];

    private const int MAX_DURATION_MINUTES = 120;

    private const int MAX_DURATION_OPTIONS = 10;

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
        return match ($this->settingGroup()) {
            SettingGroup::General => $this->generalRules(),
            SettingGroup::Contact => $this->contactRules(),
            SettingGroup::Apps => $this->appsRules(),
            SettingGroup::Branding => $this->brandingRules(),
            SettingGroup::Seo => $this->seoRules(),
            SettingGroup::Social => $this->socialRules(),
            SettingGroup::Ai => $this->aiRules(),
            SettingGroup::Content => $this->contentRules(),
        };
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
                if ($this->settingGroup() !== SettingGroup::Ai
                    || (! $this->boolean('voice_enabled') && ! $this->boolean('assistant_enabled'))) {
                    return;
                }

                if (app(SettingRepository::class)->openAiApiKey() === null) {
                    $validator->errors()->add('openai_api_key', 'Isi OPENAI_API_KEY di file .env untuk mengaktifkan fitur AI.');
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
        return [
            'tts_model.not_regex' => 'Model ini dihentikan OpenAI pada 6 Januari 2027. Gunakan gpt-realtime-2.1-mini.',
            'default_locale.in' => 'Bahasa utama harus termasuk bahasa yang aktif.',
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
            'site_name' => 'nama situs',
            'tagline' => 'tagline',
            'description' => 'deskripsi',
            'email' => 'email kontak',
            'google_play_url' => 'link Google Play',
            'app_store_url' => 'link App Store',
            'contact_phone' => 'telepon kontak',
            'address' => 'alamat',
            'footer_text' => 'teks footer',
            'logo' => 'logo',
            'favicon' => 'favicon',
            'meta_title' => 'judul meta',
            'meta_description' => 'deskripsi meta',
            'meta_keywords' => 'kata kunci',
            'og_image' => 'gambar berbagi',
            'google_analytics_id' => 'ID Google Analytics',
            'google_site_verification' => 'kode verifikasi Google',
            'whatsapp' => 'nomor WhatsApp',
            'openai_organization' => 'ID organisasi',
            'openai_project' => 'ID project',
            'tts_model' => 'model voice',
            'voice_id' => 'voice Indonesia',
            'voice_en' => 'voice Inggris',
            'voice_ms' => 'voice Melayu',
            'voice_instructions' => 'instruksi voice',
            'text_model' => 'model teks',
            'assistant_daily_limit' => 'kuota harian Libbi',
            'languages' => 'bahasa aktif',
            'languages.*' => 'bahasa aktif',
            'default_locale' => 'bahasa utama',
            'summary_durations' => 'durasi ringkasan',
            'words_per_minute' => 'kata per menit',
        ];
    }

    public function settingGroup(): SettingGroup
    {
        return $this->route('group');
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $booleans = [];

        foreach ($this->settingGroup()->booleanFields() as $field) {
            $booleans[$field] = $this->boolean($field);
        }

        $this->merge($booleans);
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function generalRules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:160'],
        ];
    }

    /**
     * The email and WhatsApp number readers use to reach the team.
     *
     * @return array<string, array<mixed>>
     */
    private function contactRules(): array
    {
        return [
            'email' => ['nullable', 'email', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
        ];
    }

    /**
     * Store pages of the mobile apps. Empty means the app is not released there yet.
     *
     * @return array<string, array<mixed>>
     */
    private function appsRules(): array
    {
        return [
            'google_play_url' => ['nullable', 'url:https', 'max:500', 'starts_with:https://play.google.com/'],
            'app_store_url' => ['nullable', 'url:https', 'max:500', 'starts_with:https://apps.apple.com/'],
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function brandingRules(): array
    {
        return [
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png', 'max:512'],
            'remove_logo' => ['boolean'],
            'remove_favicon' => ['boolean'],
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function seoRules(): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'og_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_og_image' => ['boolean'],
            'google_analytics_id' => ['nullable', 'string', 'max:30', 'regex:/^G-[A-Z0-9]+$/'],
            'google_site_verification' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'allow_indexing' => ['boolean'],
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function socialRules(): array
    {
        $urlRules = ['nullable', 'url:http,https', 'max:255'];

        return [
            'instagram' => $urlRules,
            'tiktok' => $urlRules,
            'youtube' => $urlRules,
            'facebook' => $urlRules,
            'x' => $urlRules,
            'linkedin' => $urlRules,
            'telegram' => $urlRules,
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function aiRules(): array
    {
        $voiceRules = ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9_-]+$/'];

        return [
            'openai_organization' => ['nullable', 'string', 'max:60', 'regex:/^org-[A-Za-z0-9]+$/'],
            'openai_project' => ['nullable', 'string', 'max:60', 'regex:/^proj_[A-Za-z0-9]+$/'],
            'voice_enabled' => ['boolean'],
            'tts_model' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9.-]*$/', 'not_regex:/^(tts-1|gpt-4o-mini-tts)/'],
            'voice_id' => $voiceRules,
            'voice_en' => $voiceRules,
            'voice_ms' => $voiceRules,
            'voice_instructions' => ['nullable', 'string', 'max:1000'],
            'assistant_enabled' => ['boolean'],
            'text_model' => ['sometimes', 'required', 'string', 'max:60', 'regex:/^[a-z0-9][a-z0-9.-]*$/'],
            'assistant_daily_limit' => ['sometimes', 'required', 'integer', 'between:1,200'],
            'writing_style' => ['sometimes', 'required', Rule::enum(SummaryWritingStyle::class)],
            'writing_guidelines' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function contentRules(): array
    {
        return [
            'languages' => ['required', 'array', 'min:1'],
            'languages.*' => ['string', 'distinct', Rule::in(self::LOCALES)],
            'default_locale' => ['required', 'string', Rule::in((array) $this->input('languages', []))],
            'summary_durations' => ['required', 'string', 'max:60', 'regex:/^\s*\d{1,3}(\s*,\s*\d{1,3})*\s*$/', $this->validDurations(...)],
            'words_per_minute' => ['required', 'integer', 'between:80,250'],
        ];
    }

    /**
     * @param  Closure(string): mixed  $fail
     */
    private function validDurations(string $attribute, mixed $value, Closure $fail): void
    {
        $durations = array_map(intval(...), explode(',', (string) $value));

        if (count($durations) > self::MAX_DURATION_OPTIONS) {
            $fail(sprintf('Durasi ringkasan maksimal %d pilihan.', self::MAX_DURATION_OPTIONS));
        }

        if (min($durations) < 1 || max($durations) > self::MAX_DURATION_MINUTES) {
            $fail(sprintf('Durasi ringkasan harus antara 1 sampai %d menit.', self::MAX_DURATION_MINUTES));
        }
    }
}
