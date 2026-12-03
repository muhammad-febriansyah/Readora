<?php

namespace App\Services\Auth;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Checks an ID token from Google Sign-In with Google's tokeninfo endpoint. The token must be
 * issued by Google for one of the client IDs in GOOGLE_CLIENT_IDS, still be valid, and carry
 * an email that Google has verified.
 */
class GoogleIdTokenVerifier
{
    private const string TOKEN_INFO_URL = 'https://oauth2.googleapis.com/tokeninfo';

    private const array ISSUERS = ['accounts.google.com', 'https://accounts.google.com'];

    /**
     * The Google account behind the token, or null when the token cannot be trusted.
     *
     * @return array{id: string, email: string, name: string|null}|null
     */
    public function verify(string $idToken): ?array
    {
        $clientIds = $this->clientIds();

        if ($clientIds === []) {
            return null;
        }

        try {
            $response = Http::timeout(10)->get(self::TOKEN_INFO_URL, ['id_token' => $idToken]);
        } catch (ConnectionException) {
            return null;
        }

        $claims = $response->successful() ? $response->json() : null;

        if (! is_array($claims)
            || ! in_array($claims['aud'] ?? null, $clientIds, true)
            || ! in_array($claims['iss'] ?? null, self::ISSUERS, true)
            || (int) ($claims['exp'] ?? 0) <= now()->getTimestamp()
            || ! in_array($claims['email_verified'] ?? null, [true, 'true'], true)
            || ! is_string($claims['sub'] ?? null)
            || ! is_string($claims['email'] ?? null)) {
            return null;
        }

        return [
            'id' => $claims['sub'],
            'email' => Str::lower($claims['email']),
            'name' => is_string($claims['name'] ?? null) && trim($claims['name']) !== '' ? trim($claims['name']) : null,
        ];
    }

    /**
     * @return list<string>
     */
    private function clientIds(): array
    {
        return array_values(array_filter((array) config('services.google.client_ids'), fn (mixed $id): bool => is_string($id) && $id !== ''));
    }
}
