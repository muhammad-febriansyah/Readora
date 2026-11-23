<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SingaPayGateway implements PaymentGateway
{
    private const string TOKEN_CACHE_KEY = 'singapay:access-token';

    private const int TOKEN_REFRESH_MARGIN_SECONDS = 60;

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

    private function accessToken(): string
    {
        $cachedToken = Cache::get(self::TOKEN_CACHE_KEY);

        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        try {
            $response = $this->client()
                ->withBasicAuth($this->requiredConfig('client_id'), $this->requiredConfig('client_secret'))
                ->post('/api/v1.0/access-token/b2b', ['grant_type' => 'client_credentials']);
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
