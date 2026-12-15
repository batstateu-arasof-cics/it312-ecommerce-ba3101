<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Contracts\PaymentServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Payments\Gateway\GatewayClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use JsonException;

class WebhookController extends Controller
{
    /** The gateway posts here. CSRF is disabled for this URI in bootstrap/app.php. */
    public function __invoke(
        Request $request,
        PaymentServiceInterface $payments,
        GatewayClient $gateway,
    ): JsonResponse {
        $rawBody = $request->getContent();

        if (! $gateway->hasValidWebhookSignature(
            $rawBody,
            $request->header('X-Mock-Signature'),
            $request->header('Paymongo-Signature'),
        )) {
            Log::warning('Rejected payment webhook signature', [
                'driver' => config('services.payment_gateway.driver'),
                'paymongo_signature_present' => $request->header('Paymongo-Signature') !== null,
            ]);

            return response()->json(['error' => 'Invalid webhook signature.'], 401);
        }

        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response()->json(['error' => 'Invalid JSON payload.'], 400);
        }

        if (! is_array($payload)) {
            return response()->json(['error' => 'Invalid JSON payload.'], 400);
        }

        $payments->handleWebhook($payload);

        return response()->json(['received' => true]);
    }
}
