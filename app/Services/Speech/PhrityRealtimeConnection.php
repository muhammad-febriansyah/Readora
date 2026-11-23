<?php

namespace App\Services\Speech;

use JsonException;
use Throwable;
use WebSocket\Client;
use WebSocket\Message\Close;
use WebSocket\Message\Text;

class PhrityRealtimeConnection implements RealtimeConnection
{
    public function __construct(private Client $client) {}

    /**
     * @param  array<string, mixed>  $event
     */
    public function send(array $event): void
    {
        try {
            $this->client->text(json_encode($event, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } catch (Throwable) {
            throw new SpeechSynthesisException('Koneksi ke OpenAI terputus saat mengirim teks.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function receive(): array
    {
        try {
            while (true) {
                $message = $this->client->receive();

                if ($message instanceof Close) {
                    throw new SpeechSynthesisException('OpenAI menutup koneksi sebelum voice selesai.');
                }

                if ($message instanceof Text) {
                    $event = json_decode($message->getContent(), true, flags: JSON_THROW_ON_ERROR);

                    return is_array($event) ? $event : [];
                }
            }
        } catch (SpeechSynthesisException $exception) {
            throw $exception;
        } catch (JsonException) {
            throw new SpeechSynthesisException('OpenAI mengirim respons yang tidak valid.');
        } catch (Throwable) {
            throw new SpeechSynthesisException('Koneksi ke OpenAI terputus saat menerima voice.');
        }
    }

    public function close(): void
    {
        try {
            if ($this->client->isConnected()) {
                $this->client->close();
            }

            $this->client->disconnect();
        } catch (Throwable) {
            // The session is finished, so a failed close has nothing left to protect.
        }
    }
}
