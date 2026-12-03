<?php

namespace App\Actions\Books;

use App\Enums\AudioStatus;
use App\Enums\ContentLocale;
use App\Models\BookTranslation;
use App\Models\SummaryChapter;
use App\Models\SummaryTranslation;
use App\Services\HtmlSanitizer;
use App\Services\Speech\Mp3Encoder;
use App\Services\Speech\OpenAiRealtimeSynthesizer;
use App\Services\Speech\SpeechOptions;
use App\Services\Speech\SpeechSettings;
use App\Services\Speech\SpeechSynthesisException;
use App\Services\Speech\SummaryAudioStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GenerateSummaryAudioAction
{
    public const int MAX_SEGMENT_CHARACTERS = 1500;

    /**
     * Segment marker for the closing reflection, which comes after every chapter (chapters start at 1).
     */
    private const int REFLECTION_POSITION = 0;

    private const int BYTES_PER_SECOND = OpenAiRealtimeSynthesizer::SAMPLE_RATE * 2;

    private const float SEGMENT_PAUSE_SECONDS = 0.25;

    private const float CHAPTER_PAUSE_SECONDS = 0.8;

    public function __construct(
        private OpenAiRealtimeSynthesizer $synthesizer,
        private SpeechSettings $speechSettings,
        private Mp3Encoder $encoder,
    ) {}

    /**
     * Narrate every chapter, encode it to MP3, and attach it to the translation.
     *
     * @throws SpeechSynthesisException
     */
    public function handle(SummaryTranslation $translation): void
    {
        $translation->load(['chapters', 'audio']);
        $audio = $translation->audio ?? $translation->audio()->create(['status' => AudioStatus::Pending]);
        $options = $this->speechOptions($translation);
        $generatedHash = SummaryTranslation::hashChapters($translation->chapters->all(), $translation->reflection);

        $audio->update(['status' => AudioStatus::Processing, 'error_message' => null, 'content_hash' => $generatedHash]);

        ['segments' => $segments, 'chapters' => $segmentChapters] = $this->segments($translation);

        $disk = Storage::disk(SummaryAudioStorage::DISK);
        $workId = (string) Str::uuid();
        $pcmPath = "tmp/{$workId}.pcm";
        $mp3Path = "tmp/{$workId}.mp3";
        $disk->makeDirectory('tmp');
        $pcmFile = fopen($disk->path($pcmPath), 'wb');

        if ($pcmFile === false) {
            throw new SpeechSynthesisException('File sementara untuk voice tidak bisa dibuat.');
        }

        $writtenBytes = 0;
        $chapterStarts = [];

        try {
            $this->synthesizer->synthesize($segments, $options, function (int $index, string $pcm) use ($pcmFile, $segmentChapters, &$writtenBytes, &$chapterStarts): void {
                $position = $segmentChapters[$index];
                $startsChapter = ! array_key_exists($position, $chapterStarts);

                if ($index > 0) {
                    $pause = $this->silence($startsChapter ? self::CHAPTER_PAUSE_SECONDS : self::SEGMENT_PAUSE_SECONDS);
                    fwrite($pcmFile, $pause);
                    $writtenBytes += strlen($pause);
                }

                if ($startsChapter) {
                    $chapterStarts[$position] = (int) floor($writtenBytes / self::BYTES_PER_SECOND);
                }

                fwrite($pcmFile, $pcm);
                $writtenBytes += strlen($pcm);
            });

            fclose($pcmFile);
            $pcmFile = null;

            $this->encoder->encode($disk->path($pcmPath), $disk->path($mp3Path));

            $finalPath = "summary-audio/{$workId}.mp3";
            $disk->makeDirectory('summary-audio');
            $disk->move($mp3Path, $finalPath);
        } finally {
            if (is_resource($pcmFile)) {
                fclose($pcmFile);
            }

            $disk->delete([$pcmPath, $mp3Path]);
        }

        $previousPath = $audio->file_path;

        DB::transaction(function () use ($translation, $audio, $options, $generatedHash, $finalPath, $disk, $writtenBytes, $chapterStarts): void {
            $currentChapters = $translation->chapters()->get();
            $currentReflection = SummaryTranslation::query()->whereKey($translation->id)->value('reflection');
            $isCurrent = SummaryTranslation::hashChapters($currentChapters->all(), $currentReflection) === $generatedHash;

            $audio->update([
                'status' => $isCurrent ? AudioStatus::Ready : AudioStatus::Stale,
                'file_path' => $finalPath,
                'duration_seconds' => (int) round($writtenBytes / self::BYTES_PER_SECOND),
                'file_size' => $disk->size($finalPath),
                'voice_name' => $options->voice,
                'model' => $options->model,
                'error_message' => null,
            ]);

            if ($isCurrent) {
                foreach ($currentChapters as $chapter) {
                    $chapter->update(['audio_start_seconds' => $chapterStarts[$chapter->position] ?? null]);
                }

                $translation->update(['reflection_audio_start_seconds' => $chapterStarts[self::REFLECTION_POSITION] ?? null]);
            }
        });

        if ($previousPath !== null && $previousPath !== $finalPath) {
            $disk->delete($previousPath);
        }
    }

    /**
     * Speech settings for one translation: the book's chosen voice and narration style for that language, or the site defaults.
     */
    private function speechOptions(SummaryTranslation $translation): SpeechOptions
    {
        $narration = BookTranslation::query()
            ->where('book_id', $translation->summary()->value('book_id'))
            ->where('locale', $translation->locale)
            ->first(['id', 'narration_voice', 'narration_style']);

        return $this->speechSettings->options($translation->locale, $narration?->narration_voice, $narration?->narration_style?->instruction());
    }

    /**
     * @return array{segments: list<string>, chapters: list<int>}
     */
    private function segments(SummaryTranslation $translation): array
    {
        $segments = [];
        $chapters = [];

        /** @var SummaryChapter $chapter */
        foreach ($translation->chapters as $chapter) {
            foreach ($this->splitText("{$chapter->title}.\n\n{$chapter->plainText()}") as $segment) {
                $segments[] = $segment;
                $chapters[] = $chapter->position;
            }
        }

        $reflection = HtmlSanitizer::toPlainText($translation->reflection);

        if ($reflection !== '') {
            $heading = match ($translation->locale) {
                ContentLocale::English => 'Closing reflection',
                ContentLocale::Indonesian, ContentLocale::Malay => 'Refleksi penutup',
            };

            foreach ($this->splitText("{$heading}.\n\n{$reflection}") as $segment) {
                $segments[] = $segment;
                $chapters[] = self::REFLECTION_POSITION;
            }
        }

        return ['segments' => $segments, 'chapters' => $chapters];
    }

    /**
     * Split on sentence boundaries so narration never stops in the middle of a thought.
     *
     * @return list<string>
     */
    private function splitText(string $text): array
    {
        $pieces = [];

        foreach (preg_split('/(?<=[.!?…])\s+/u', trim($text)) ?: [] as $sentence) {
            array_push($pieces, ...$this->splitLongSentence($sentence));
        }

        $segments = [];
        $current = '';

        foreach ($pieces as $piece) {
            $candidate = $current === '' ? $piece : "{$current} {$piece}";

            if (mb_strlen($candidate) > self::MAX_SEGMENT_CHARACTERS) {
                $segments[] = $current;
                $current = $piece;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $segments[] = $current;
        }

        return $segments;
    }

    /**
     * @return list<string>
     */
    private function splitLongSentence(string $sentence): array
    {
        if (mb_strlen($sentence) <= self::MAX_SEGMENT_CHARACTERS) {
            return [$sentence];
        }

        $parts = [];
        $current = '';

        foreach (preg_split('/\s+/u', $sentence) ?: [] as $word) {
            foreach (mb_str_split($word, self::MAX_SEGMENT_CHARACTERS) as $wordPart) {
                $candidate = $current === '' ? $wordPart : "{$current} {$wordPart}";

                if (mb_strlen($candidate) > self::MAX_SEGMENT_CHARACTERS) {
                    $parts[] = $current;
                    $current = $wordPart;
                } else {
                    $current = $candidate;
                }
            }
        }

        if ($current !== '') {
            $parts[] = $current;
        }

        return $parts;
    }

    private function silence(float $seconds): string
    {
        return str_repeat("\0\0", (int) round(OpenAiRealtimeSynthesizer::SAMPLE_RATE * $seconds));
    }
}
