<?php

namespace App\Services\Speech;

interface RealtimeConnector
{
    public function connect(SpeechOptions $options): RealtimeConnection;
}
