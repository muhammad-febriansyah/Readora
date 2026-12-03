<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JsonException;

/**
 * Sends push notifications through Firebase Cloud Messaging (HTTP v1). It signs in with the
 * service account file named by FIREBASE_CREDENTIALS, without an extra package: the OAuth
 * token is requested with a JWT signed by openssl.
 */
class FcmClient
{
    private const string SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const string TOKEN_CACHE_KEY = 'fcm:access-token';

    /**
     * @var array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private ?array $credentials = null;

    /**
     * Whether a readable service account file is configured.
     */
    public function isConfigured(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * Send one notification to every phone subscribed to the topic.
     *
     * @param  array<string, string>  $data
     *
     * @throws PushException
     */
    public function sendToTopic(string $topic, string $title, string $body, array $data = []): void
    {
        $credentials = $this->credentials() ?? throw new PushException('FIREBASE_CREDENTIALS is not set or unreadable.');

        $response = Http::withToken($this->accessToken($credentials))
            ->acceptJson()
            ->timeout(15)
            ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", [
                'message' => [
                    'topic' => $topic,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => (object) $data,
                    'android' => ['priority' => 'high'],
                    'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                ],
            ]);

        if ($response->failed()) {
            throw new PushException("Firebase refused the message ({$response->status()}).");
        }
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri: string}  $credentials
     *
     * @throws PushException
     */
    private function accessToken(array $credentials): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $assertion = $this->jwt([
            'iss' => $credentials['client_email'],
            'scope' => self::SCOPE,
            'aud' => $credentials['token_uri'],
            'iat' => $now,
            'exp' => $now + 3600,
        ], $credentials['private_key']);

        $response = Http::asForm()->acceptJson()->timeout(15)->post($credentials['token_uri'], [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]);

        $token = $response->json('access_token');

        if ($response->failed() || ! is_string($token) || $token === '') {
            throw new PushException("Google refused the service account ({$response->status()}).");
        }

        // Tokens last an hour; renew a few minutes early.
        Cache::put(self::TOKEN_CACHE_KEY, $token, max(60, (int) $response->json('expires_in', 3600) - 300));

        return $token;
    }

    /**
     * @param  array<string, string|int>  $claims
     *
     * @throws PushException
     */
    private function jwt(array $claims, string $privateKey): string
    {
        $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');

        try {
            $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR)).'.'.$encode(json_encode($claims, JSON_THROW_ON_ERROR));
        } catch (JsonException $exception) {
            throw new PushException('The JWT could not be encoded.', previous: $exception);
        }

        $signature = '';

        if (! openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new PushException('The service account key could not sign the JWT.');
        }

        return $unsigned.'.'.$encode($signature);
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private function credentials(): ?array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $path = (string) config('services.fcm.credentials');

        if ($path === '' || ! is_readable($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data)) {
            return null;
        }

        foreach (['project_id', 'client_email', 'private_key'] as $key) {
            if (! isset($data[$key]) || ! is_string($data[$key]) || $data[$key] === '') {
                return null;
            }
        }

        return $this->credentials = [
            'project_id' => $data['project_id'],
            'client_email' => $data['client_email'],
            'private_key' => $data['private_key'],
            'token_uri' => is_string($data['token_uri'] ?? null) ? $data['token_uri'] : 'https://oauth2.googleapis.com/token',
        ];
    }
}
