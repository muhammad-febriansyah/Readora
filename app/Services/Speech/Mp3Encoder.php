<?php

namespace App\Services\Speech;

use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Facades\Process;

/**
 * Turns the raw speech of the realtime model into a small MP3 with ffmpeg.
 */
class Mp3Encoder
{
    private const int TIMEOUT_SECONDS = 300;

    public function __construct(#[Config('services.ffmpeg.path')] private string $ffmpegPath) {}

    /**
     * Encode 16-bit mono PCM at the model's sample rate to a 64 kbps MP3.
     *
     * @throws SpeechSynthesisException
     */
    public function encode(string $pcmPath, string $mp3Path): void
    {
        $result = Process::timeout(self::TIMEOUT_SECONDS)->run([
            $this->ffmpegPath,
            '-y',
            '-hide_banner',
            '-loglevel', 'error',
            '-f', 's16le',
            '-ar', (string) OpenAiRealtimeSynthesizer::SAMPLE_RATE,
            '-ac', '1',
            '-i', $pcmPath,
            '-c:a', 'libmp3lame',
            '-b:a', '64k',
            $mp3Path,
        ]);

        if ($result->failed()) {
            throw new SpeechSynthesisException('Gagal mengubah voice ke MP3. Pastikan ffmpeg terpasang di server.');
        }
    }
}
