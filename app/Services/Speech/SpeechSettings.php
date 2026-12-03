<?php

namespace App\Services\Speech;

use App\Enums\ContentLocale;
use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;

/**
 * Speech options from the AI settings: the OpenAI key and model, with a voice and narration
 * direction that fall back to the site defaults of the language.
 */
class SpeechSettings
{
    public function __construct(private SettingRepository $settings) {}

    /**
     * @throws SpeechSynthesisException when the OpenAI key is missing
     */
    public function options(ContentLocale $locale, ?string $voice = null, ?string $style = null): SpeechOptions
    {
        $ai = $this->settings->group(SettingGroup::Ai);
        $apiKey = $this->settings->openAiApiKey();

        if ($apiKey === null) {
            throw new SpeechSynthesisException('OPENAI_API_KEY belum diisi di file .env.');
        }

        return new SpeechOptions(
            apiKey: $apiKey,
            model: $ai['tts_model'],
            voice: $voice ?? $ai["voice_{$locale->value}"],
            languageName: match ($locale) {
                ContentLocale::Indonesian => 'Indonesian',
                ContentLocale::English => 'English',
                ContentLocale::Malay => 'Malay',
            },
            style: $style ?? $ai['voice_instructions'],
            organization: $ai['openai_organization'],
            project: $ai['openai_project'],
        );
    }
}
