<?php

namespace App\Services\Speech;

use Illuminate\Container\Attributes\Config;
use Throwable;
use WebSocket\Client;
use WebSocket\Middleware\CloseHandler;
use WebSocket\Middleware\PingResponder;

class PhrityRealtimeConnector implements RealtimeConnector
{
    private const int READ_TIMEOUT_SECONDS = 90;

    public function __construct(#[Config('services.openai.realtime_url')] private string $realtimeUrl) {}

    public function connect(SpeechOptions $options): RealtimeConnection
    {
        $client = new Client($this->realtimeUrl.'?'.http_build_query(['model' => $options->model]));

        $client->setTimeout(self::READ_TIMEOUT_SECONDS)
            ->addMiddleware(new CloseHandler)
            ->addMiddleware(new PingResponder)
            ->addHeader('Authorization', 'Bearer '.$options->apiKey);

        if ($options->organization !== null) {
            $client->addHeader('OpenAI-Organization', $options->organization);
        }

        if ($options->project !== null) {
            $client->addHeader('OpenAI-Project', $options->project);
        }

        try {
            $client->connect();
        } catch (Throwable) {
            throw new SpeechSynthesisException('Gagal terhubung ke OpenAI. Periksa API key, akses model, dan koneksi server.');
        }

        return new PhrityRealtimeConnection($client);
    }
}
