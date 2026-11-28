<?php

namespace App\Services\Ai;

use App\Enums\SettingGroup;
use App\Repositories\SettingRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class OpenAiTextGenerator
{
    public function __construct(private SettingRepository $settings) {}

    /**
     * Generate text through the OpenAI Responses API without storing it at OpenAI.
     *
     * Pass a JSON schema to force structured output; the returned text is then the JSON document.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{name: string, schema: array<string, mixed>}|null  $jsonSchema
     *
     * @throws TextGenerationException
     */
    public function generate(string $instructions, array $messages, int $maxOutputTokens, int $timeoutSeconds = 60, ?array $jsonSchema = null): GeneratedText
    {
        $apiKey = $this->settings->openAiApiKey();

        if ($apiKey === null) {
            throw new TextGenerationException('OPENAI_API_KEY belum diisi di file .env.');
        }

        $ai = $this->settings->group(SettingGroup::Ai);
        $model = (string) $ai['text_model'];

        try {
            $response = Http::withToken($apiKey)
                ->withHeaders(array_filter([
                    'OpenAI-Organization' => $ai['openai_organization'],
                    'OpenAI-Project' => $ai['openai_project'],
                ]))
                ->acceptJson()
                ->connectTimeout(10)
                ->timeout($timeoutSeconds)
                ->post((string) config('services.openai.responses_url'), array_filter([
                    'model' => $model,
                    'instructions' => $instructions,
                    'input' => $messages,
                    'max_output_tokens' => $maxOutputTokens,
                    'reasoning' => ['effort' => 'low'],
                    'store' => false,
                    'text' => $jsonSchema === null ? null : [
                        'format' => ['type' => 'json_schema', 'name' => $jsonSchema['name'], 'schema' => $jsonSchema['schema'], 'strict' => true],
                    ],
                ], fn (mixed $value): bool => $value !== null));
        } catch (ConnectionException) {
            throw new TextGenerationException('Tidak bisa terhubung ke OpenAI.');
        }

        if ($response->failed()) {
            throw new TextGenerationException($this->failureMessage($response));
        }

        $text = $this->outputText($response);

        if ($response->json('status') !== 'completed' || $text === '') {
            throw new TextGenerationException('OpenAI tidak mengembalikan jawaban lengkap.');
        }

        return new GeneratedText(
            text: $text,
            model: $model,
            inputTokens: $response->json('usage.input_tokens'),
            outputTokens: $response->json('usage.output_tokens'),
        );
    }

    private function outputText(Response $response): string
    {
        return trim(collect($response->json('output', []))
            ->where('type', 'message')
            ->flatMap(fn (array $item): array => $item['content'] ?? [])
            ->where('type', 'output_text')
            ->pluck('text')
            ->implode(''));
    }

    private function failureMessage(Response $response): string
    {
        return match ($response->status()) {
            401, 403 => 'API key OpenAI ditolak.',
            404 => 'Model teks OpenAI tidak ditemukan.',
            429 => 'Batas pemakaian OpenAI tercapai.',
            default => 'OpenAI gagal memproses permintaan.',
        };
    }
}
