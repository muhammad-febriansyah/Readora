<?php

namespace App\Actions\Books;

use App\Enums\ContentLocale;
use App\Enums\NarrationStyle;
use App\Enums\NarrationVoice;
use App\Services\Speech\Mp3Encoder;
use App\Services\Speech\OpenAiRealtimeSynthesizer;
use App\Services\Speech\SpeechSettings;
use App\Services\Speech\SpeechSynthesisException;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Reads one short passage aloud in a voice and narration style, so an editor can compare narrators
 * before a whole catalog is voiced. The passage is the same for every voice of a language.
 */
class GenerateVoiceSampleAction
{
    public const string DIRECTORY = 'voice-samples';

    private const float PARAGRAPH_PAUSE_SECONDS = 0.5;

    /**
     * About a minute of narration per language, written for this purpose.
     *
     * @var array<string, list<string>>
     */
    private const array PASSAGES = [
        'id' => [
            'Bayangkan kamu hanya punya sepuluh menit sehari untuk membaca. Kedengarannya sedikit, tapi dalam setahun itu lebih dari enam puluh jam, cukup untuk menamatkan puluhan buku.',
            'Kuncinya bukan tekad yang besar, melainkan kebiasaan yang kecil. Tempelkan waktu membaca pada kegiatan yang sudah pasti kamu lakukan, misalnya saat menunggu kopi atau dalam perjalanan pulang.',
            'Lalu, setelah satu bab selesai, tanyakan satu hal pada dirimu sendiri: gagasan apa yang ingin aku coba besok? Satu gagasan yang dipraktikkan jauh lebih berharga daripada sepuluh yang hanya diingat.',
        ],
        'en' => [
            'Imagine you only have ten minutes a day to read. It sounds like very little, yet over a year it adds up to more than sixty hours, enough to finish dozens of books.',
            'The key is not a big resolution but a small habit. Attach your reading time to something you already do every day, like waiting for your coffee or riding home from work.',
            'Then, when you finish a chapter, ask yourself one question: which idea do I want to try tomorrow? One idea you put into practice is worth far more than ten you only remember.',
        ],
        'ms' => [
            'Bayangkan anda hanya ada sepuluh minit sehari untuk membaca. Bunyinya sedikit, tetapi dalam setahun ia melebihi enam puluh jam, cukup untuk menamatkan berpuluh-puluh buah buku.',
            'Kuncinya bukan azam yang besar, tetapi tabiat yang kecil. Kaitkan masa membaca dengan perkara yang sudah anda lakukan setiap hari, seperti semasa menunggu kopi atau dalam perjalanan pulang.',
            'Kemudian, selepas selesai satu bab, tanya diri anda satu soalan: idea apakah yang mahu saya cuba esok? Satu idea yang diamalkan jauh lebih bernilai daripada sepuluh yang sekadar diingati.',
        ],
    ];

    public function __construct(
        private OpenAiRealtimeSynthesizer $synthesizer,
        private SpeechSettings $speechSettings,
        private Mp3Encoder $encoder,
    ) {}

    /**
     * Where the sample of a voice and style is kept on the private audio disk.
     */
    public static function path(ContentLocale $locale, NarrationVoice $voice, NarrationStyle $style): string
    {
        return self::DIRECTORY."/{$locale->value}/{$voice->value}-{$style->value}.mp3";
    }

    /**
     * Narrate the passage and save it as MP3, replacing an earlier sample of the same voice and style.
     *
     * @throws SpeechSynthesisException
     */
    public function handle(ContentLocale $locale, NarrationVoice $voice, NarrationStyle $style): string
    {
        $options = $this->speechSettings->options($locale, $voice->value, $style->instruction());
        $disk = Storage::disk(SummaryAudioStorage::DISK);
        $workId = (string) Str::uuid();
        $pcmPath = "tmp/{$workId}.pcm";
        $mp3Path = "tmp/{$workId}.mp3";
        $finalPath = self::path($locale, $voice, $style);
        $pause = str_repeat("\0\0", (int) round(OpenAiRealtimeSynthesizer::SAMPLE_RATE * self::PARAGRAPH_PAUSE_SECONDS));

        $disk->makeDirectory('tmp');
        $disk->put($pcmPath, '');

        try {
            $this->synthesizer->synthesize(self::PASSAGES[$locale->value], $options, function (int $index, string $pcm) use ($disk, $pcmPath, $pause): void {
                $disk->append($pcmPath, ($index > 0 ? $pause : '').$pcm, '');
            });

            $this->encoder->encode($disk->path($pcmPath), $disk->path($mp3Path));
            $disk->makeDirectory(dirname($finalPath));
            $disk->delete($finalPath);
            $disk->move($mp3Path, $finalPath);
        } finally {
            $disk->delete([$pcmPath, $mp3Path]);
        }

        return $finalPath;
    }
}
