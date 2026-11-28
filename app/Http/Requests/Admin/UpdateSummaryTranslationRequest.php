<?php

namespace App\Http\Requests\Admin;

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Enums\SummaryStatus;
use App\Models\Summary;
use App\Models\SummaryTranslation;
use App\Repositories\SettingRepository;
use App\Services\HtmlSanitizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSummaryTranslationRequest extends FormRequest
{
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
        return [
            'status' => ['required', Rule::enum(SummaryStatus::class)],
            'chapters' => ['required', 'array', 'min:1', 'max:50'],
            'chapters.*.title' => ['required', 'string', 'max:255'],
            'chapters.*.content' => ['required', 'string', 'max:50000'],
        ];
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
                if ($validator->errors()->isNotEmpty()
                    || $this->input('status') !== SummaryStatus::Published->value
                    || ! app(SettingRepository::class)->group(SettingGroup::Ai)['voice_enabled']) {
                    return;
                }

                /** @var Summary $summary */
                $summary = $this->route('summary');
                /** @var ContentLocale $locale */
                $locale = $this->route('locale');

                $audio = $summary->translations()->with('audio')->where('locale', $locale)->first()?->audio;
                $matchesText = $audio?->content_hash === SummaryTranslation::hashChapters((array) $this->input('chapters'));

                if ($audio?->status !== AudioStatus::Ready || ! $matchesText) {
                    $validator->errors()->add('status', 'Voice harus siap dan sesuai teks terbaru sebelum diterbitkan.');
                }
            },
        ];
    }

    /**
     * Turn legacy plain text into paragraphs and reduce the editor HTML to the safe allowlist.
     */
    protected function prepareForValidation(): void
    {
        $chapters = $this->input('chapters');

        if (! is_array($chapters)) {
            return;
        }

        $sanitizer = app(HtmlSanitizer::class);

        foreach ($chapters as $index => $chapter) {
            if (is_array($chapter) && is_string($chapter['content'] ?? null)) {
                $chapters[$index]['content'] = $sanitizer->clean(HtmlSanitizer::fromPlainText($chapter['content']));
            }
        }

        $this->merge(['chapters' => $chapters]);
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status',
            'chapters' => 'bab',
            'chapters.*.title' => 'judul bab',
            'chapters.*.content' => 'isi bab',
        ];
    }
}
