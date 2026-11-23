<?php

namespace App\Services\Speech;

interface RealtimeConnection
{
    /**
     * @param  array<string, mixed>  $event
     */
    public function send(array $event): void;

    /**
     * Block until the next server event arrives.
     *
     * @return array<string, mixed>
     */
    public function receive(): array;

    public function close(): void;
}
