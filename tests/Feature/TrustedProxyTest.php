<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/_proxy-probe', fn () => ['secure' => request()->secure(), 'ip' => request()->ip()]);
});

test('requests through a trusted proxy keep the https scheme and the client ip', function () {
    config(['trustedproxy.proxies' => '172.28.0.0/16']);

    $this->withServerVariables(['REMOTE_ADDR' => '172.28.0.5'])
        ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'])
        ->getJson('/_proxy-probe')
        ->assertExactJson(['secure' => true, 'ip' => '203.0.113.7']);
});

test('forwarded headers from other addresses are ignored', function (?string $proxies) {
    config(['trustedproxy.proxies' => $proxies]);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])
        ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'])
        ->getJson('/_proxy-probe')
        ->assertExactJson(['secure' => false, 'ip' => '198.51.100.9']);
})->with(['no proxies configured' => [null], 'another proxy' => ['172.28.0.0/16']]);
