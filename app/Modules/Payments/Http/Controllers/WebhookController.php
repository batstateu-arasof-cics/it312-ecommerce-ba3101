<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Contracts\PaymentServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Payments\Gateway\GatewayClient;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /** The gateway posts here. CSRF is disabled for this URI in bootstrap/app.php. */
    public function __invoke(Request $request, PaymentServiceInterface $payments, GatewayClient $gateway)
    {
        $signature = (string) $request->header('X-Mock-Signature', '');
        $expected = $gateway->expectedSignature($request->getContent());

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $payments->handleWebhook($request->json()->all());

        return response()->json(['received' => true]);
    }
}
