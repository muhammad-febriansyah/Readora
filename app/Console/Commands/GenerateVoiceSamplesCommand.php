<?php

namespace App\Console\Commands;

use App\Actions\Books\GenerateVoiceSampleAction;
use App\Enums\ContentLocale;
use App\Enums\NarrationStyle;
use App\Enums\NarrationVoice;
use App\Services\Speech\SpeechSynthesisException;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('readora:voice-samples
    {--locale=id : Language of the passage: id, en, or ms}
    {--voices=marin,cedar,coral,sage,ash : Voices to record, separated by commas}
    {--styles=warm,teacher,storyteller,calm : Narration styles to record, separated by commas}
    {--force : Record again samples that already exist}')]
#[Description('Record the same short passage in several voices and narration styles, to compare them in the admin under Contoh Suara')]
class GenerateVoiceSamplesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(GenerateVoiceSampleAction $generateSample): int
    {
        $locale = ContentLocale::tryFrom((string) $this->option('locale'));
        $voices = $this->enumList(NarrationVoice::class, (string) $this->option('voices'));
        $styles = $this->enumList(NarrationStyle::class, (string) $this->option('styles'));

        if ($locale === null || $voices === null || $styles === null) {
            $this->components->error('Bahasa, suara, atau gaya bicara tidak dikenal. Suara: '.implode(', ', array_column(NarrationVoice::cases(), 'value')).'. Gaya: '.implode(', ', array_column(NarrationStyle::cases(), 'value')).'.');

            return self::FAILURE;
        }

        $failed = 0;

        foreach ($voices as $voice) {
            foreach ($styles as $style) {
                $label = "{$voice->label()} · {$style->label()}";

                if (! $this->option('force') && Storage::disk(SummaryAudioStorage::DISK)->exists(GenerateVoiceSampleAction::path($locale, $voice, $style))) {
                    $this->components->twoColumnDetail($label, 'sudah ada');

                    continue;
                }

                try {
                    $this->components->task($label, fn () => $generateSample->handle($locale, $voice, $style));
                } catch (SpeechSynthesisException $exception) {
                    $failed++;
                    $this->components->error("{$label}: {$exception->getMessage()}");
                }
            }
        }

        $this->components->info('Dengarkan di admin, menu Contoh Suara.');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @template TEnum of NarrationVoice|NarrationStyle
     *
     * @param  class-string<TEnum>  $enum
     * @return list<TEnum>|null Null when a value is not a case of the enum.
     */
    private function enumList(string $enum, string $values): ?array
    {
        $cases = [];

        foreach (array_filter(array_map('trim', explode(',', $values))) as $value) {
            $case = $enum::tryFrom($value);

            if ($case === null) {
                return null;
            }

            $cases[] = $case;
        }

        return $cases === [] ? null : $cases;
    }
}
