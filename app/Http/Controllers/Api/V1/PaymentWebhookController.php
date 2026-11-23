<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Payments\ProcessPaymentNotificationAction;
use App\Http\Controllers\Controller;
use App\Services\Payments\InvalidPaymentWebhook;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    /**
     * Receive a signed payment notification from the gateway.
     */
    public function __invoke(Request $request, PaymentGateway $gateway, ProcessPaymentNotificationAction $processNotification): JsonResponse
    {
        try {
            $notification = $gateway->parseWebhook($request);
        } catch (InvalidPaymentWebhook) {
            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        if ($notification !== null) {
            $processNotification->handle($gateway->provider(), $notification);
        }

        return response()->json(['status' => 'success']);
    }
}
