<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SingaPayGateway implements PaymentGateway
{
    private const string TOKEN_CACHE_KEY = 'singapay:access-token';

    private const int TOKEN_REFRESH_MARGIN_SECONDS = 60;

    /**
     * The token signature uses the date in SingaPay's own timezone.
     */
    private const string SINGAPAY_TIMEZONE = 'Asia/Jakarta';

    public function provider(): string
    {
        return 'singapay';
    }

    /**
     * Create a single-use SingaPay payment link for an order.
     */
    public function createPaymentLink(Order $order): PaymentLink
    {
        $accountId = $this->requiredConfig('account_id');

        try {
            $response = $this->client()
                ->withToken($this->accessToken())
                ->post("/api/v2.0/payment-link/{$accountId}", [
                    'reff_no' => $order->order_number,
                    'description' => "Readora {$order->order_number}",
                    'payment_link_type' => 'total',
                    'total_amount' => $order->total,
                    'max_usage' => 1,
                    'expired_at' => $order->expires_at?->toIso8601String(),
                    // Back to readora.id, which offers a button into the app. Custom schemes are not accepted here.
                    'success_redirect_url' => route('payment.return', ['order' => $order->id, 'hasil' => 'berhasil']),
                    'expired_redirect_url' => route('payment.return', ['order' => $order->id, 'hasil' => 'kedaluwarsa']),
                ]);
        } catch (ConnectionException) {
            throw new PaymentGatewayException('SingaPay could not be reached.');
        }

        $paymentUrl = $response->json('data.payment_url');

        if (! $response->successful() || ! is_string($paymentUrl) || $paymentUrl === '') {
            throw new PaymentGatewayException("SingaPay rejected the payment link with status {$response->status()}.");
        }

        return new PaymentLink($order->order_number, $paymentUrl);
    }

    /**
     * Verify the HMAC-SHA512 signature and read a payment link notification.
     */
    public function parseWebhook(Request $request): ?PaymentNotification
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! $this->hasValidSignature($request, $payload)) {
            throw new InvalidPaymentWebhook('Invalid signature');
        }

        $transaction = data_get($payload, 'data.transaction');
        $reference = data_get($payload, 'data.payment.additional_info.payment_link.reff_no');

        if (! is_array($transaction) || data_get($transaction, 'type') !== 'pl' || ! is_string($reference)) {
            return null;
        }

        $status = PaymentStatus::tryFrom((string) data_get($transaction, 'status'));
        $transactionId = (string) data_get($transaction, 'reff_no');

        if ($status === null || $transactionId === '') {
            return null;
        }

        return new PaymentNotification(
            eventKey: "{$transactionId}:{$status->value}",
            reference: $reference,
            transactionId: $transactionId,
            status: $status,
            amountInCents: (int) round(((float) data_get($transaction, 'amount.value')) * 100),
            currency: (string) data_get($transaction, 'amount.currency'),
            payload: $payload,
        );
    }

    /**
     * @param  array<mixed>  $payload
     */
    private function hasValidSignature(Request $request, array $payload): bool
    {
        $secret = config('services.singapay.client_secret');
        $signature = (string) $request->header('X-Signature');
        $timestamp = (string) $request->header('X-Timestamp');
        $accessToken = (string) $request->bearerToken();

        if (blank($secret) || $signature === '' || $timestamp === '') {
            return false;
        }

        $this->sortKeysRecursively($payload);

        $normalizedBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $hashedBody = hash('sha256', (string) $normalizedBody);
        $stringToSign = "POST:{$request->getRequestUri()}:{$accessToken}:{$hashedBody}:{$timestamp}";

        return hash_equals(hash_hmac('sha512', $stringToSign, (string) $secret), $signature);
    }

    /**
     * @param  array<mixed>  $values
     */
    private function sortKeysRecursively(array &$values): void
    {
        if (! array_is_list($values)) {
            ksort($values, SORT_STRING);
        }

        foreach ($values as &$value) {
            if (is_array($value)) {
                $this->sortKeysRecursively($value);
            }
        }
    }

    /**
     * Accounts of the merchant. The account ULID goes in SINGAPAY_ACCOUNT_ID.
     *
     * @return list<array{id: string, name: string, status: string, account_type: ?string}>
     */
    public function accounts(): array
    {
        $response = $this->securedRequest(fn (PendingRequest $client) => $client->get('/api/v1.0/accounts'));

        return array_values(array_map(function (mixed $account): array {
            $type = data_get($account, 'account_type');

            return [
                'id' => (string) data_get($account, 'id'),
                'name' => (string) data_get($account, 'name'),
                'status' => (string) data_get($account, 'status'),
                'account_type' => is_string($type) ? $type : null,
            ];
        }, (array) $response->json('data')));
    }

    /**
     * Create an account owned by the merchant and return its ULID.
     */
    public function createAccount(string $name): string
    {
        $response = $this->securedRequest(fn (PendingRequest $client) => $client->post('/api/v1.0/accounts', [
            'name' => $name,
            'account_type' => 'owned',
        ]));

        $accountId = $response->json('data.id');

        if (! is_string($accountId) || $accountId === '') {
            throw new PaymentGatewayException('SingaPay did not return the new account id.');
        }

        return $accountId;
    }

    /**
     * @param  callable(PendingRequest): Response  $send
     */
    private function securedRequest(callable $send): Response
    {
        try {
            $response = $send($this->client()->withToken($this->accessToken()));
        } catch (ConnectionException) {
            throw new PaymentGatewayException('SingaPay could not be reached.');
        }

        if (! $response->successful()) {
            throw new PaymentGatewayException("SingaPay answered with status {$response->status()}: ".Str::limit((string) $response->json('message', $response->body()), 200));
        }

        return $response;
    }

    /**
     * Exchange the client credentials for a token (v1.1: signed with the client secret instead of Basic auth).
     */
    private function accessToken(): string
    {
        $cachedToken = Cache::get(self::TOKEN_CACHE_KEY);

        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        $clientId = $this->requiredConfig('client_id');
        $clientSecret = $this->requiredConfig('client_secret');
        $date = now(self::SINGAPAY_TIMEZONE)->format('Ymd');

        try {
            $response = $this->client()
                ->withHeaders([
                    'X-CLIENT-ID' => $clientId,
                    'X-Signature' => hash_hmac('sha512', "{$clientId}_{$clientSecret}_{$date}", $clientSecret),
                ])
                ->post('/api/v1.1/access-token/b2b', ['grant_type' => 'client_credentials']);
        } catch (ConnectionException) {
            throw new PaymentGatewayException('SingaPay could not be reached.');
        }

        $token = $response->json('data.access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new PaymentGatewayException("SingaPay rejected the credentials with status {$response->status()}.");
        }

        $lifetime = max(1, (int) $response->json('data.expires_in', 3600) - self::TOKEN_REFRESH_MARGIN_SECONDS);
        Cache::put(self::TOKEN_CACHE_KEY, $token, now()->addSeconds($lifetime));

        return $token;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.singapay.base_url'))
            ->withHeaders(['X-PARTNER-ID' => $this->requiredConfig('partner_id')])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    private function requiredConfig(string $key): string
    {
        $value = config("services.singapay.{$key}");

        if (blank($value)) {
            throw new PaymentGatewayException('SingaPay is not configured.');
        }

        return (string) $value;
    }
}
