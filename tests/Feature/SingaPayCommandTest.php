<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['services.singapay' => [
        'base_url' => 'https://singapay.test',
        'partner_id' => 'partner-uji',
        'client_id' => 'client-uji',
        'client_secret' => 'rahasia-uji',
        'account_id' => '01KACCOUNTREADORA',
    ]]);
    Cache::forget('singapay:access-token');
});

function fakeSingaPayAccounts(array $accounts = [['id' => '01KACCOUNTREADORA', 'name' => 'Readora', 'status' => 'active', 'account_type' => 'owned']]): void
{
    Http::fake([
        'singapay.test/api/v1.1/access-token/b2b' => Http::response(['data' => ['access_token' => 'token-uji', 'expires_in' => '3600']]),
        'singapay.test/api/v1.0/accounts' => Http::response(['status' => 200, 'success' => true, 'data' => $accounts]),
    ]);
}

test('it lists the accounts with the configured credentials', function () {
    fakeSingaPayAccounts();

    $this->artisan('readora:singapay')
        ->expectsOutputToContain('Kredensial diterima SingaPay.')
        ->expectsOutputToContain('01KACCOUNTREADORA')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && str_ends_with($request->url(), '/api/v1.0/accounts')
        && $request->hasHeader('Authorization', 'Bearer token-uji')
        && $request->hasHeader('X-PARTNER-ID', 'partner-uji'));
});

test('it fails when the configured account id is not one of the accounts', function () {
    fakeSingaPayAccounts([['id' => '01KOTHER', 'name' => 'Lain', 'status' => 'active', 'account_type' => 'owned']]);

    $this->artisan('readora:singapay')
        ->expectsOutputToContain('SINGAPAY_ACCOUNT_ID tidak ada di daftar akun')
        ->assertFailed();
});

test('it creates an owned account and prints its id', function () {
    Http::fake([
        'singapay.test/api/v1.1/access-token/b2b' => Http::response(['data' => ['access_token' => 'token-uji', 'expires_in' => '3600']]),
        'singapay.test/api/v1.0/accounts' => fn (Request $request) => $request->method() === 'POST'
            ? Http::response(['status' => 200, 'success' => true, 'data' => ['id' => '01KNEWACCOUNT', 'name' => 'Readora']])
            : Http::response(['status' => 200, 'success' => true, 'data' => [['id' => '01KNEWACCOUNT', 'name' => 'Readora', 'status' => 'active', 'account_type' => 'owned']]]),
    ]);
    config(['services.singapay.account_id' => null]);

    $this->artisan('readora:singapay', ['--create' => 'Readora'])
        ->expectsOutputToContain('SINGAPAY_ACCOUNT_ID=01KNEWACCOUNT')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/api/v1.0/accounts')
        && $request['name'] === 'Readora'
        && $request['account_type'] === 'owned');
});

test('it reports rejected credentials without exposing them', function () {
    Http::fake(['singapay.test/*' => Http::response(['message' => 'Invalid signature'], 401)]);

    $this->artisan('readora:singapay')
        ->expectsOutputToContain('SingaPay menolak atau tidak bisa dihubungi')
        ->doesntExpectOutputToContain('rahasia-uji')
        ->assertFailed();
});
