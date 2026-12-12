<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentReturnController extends Controller
{
    /** Show the page the customer returns to after completing online payment. */
    public function success(Request $request): View
    {
        return $this->renderReturnView($request, 'payments::success');
    }

    /** Show the page the customer returns to after a failed or cancelled online payment. */
    public function failed(Request $request): View
    {
        return $this->renderReturnView($request, 'payments::failed');
    }

    private function renderReturnView(Request $request, string $view): View
    {
        $payment = null;
        $checkoutId = $request->query('checkout_id');

        if (is_string($checkoutId) && $checkoutId !== '') {
            $payment = Payment::with('order')
                ->where('gateway_reference', $checkoutId)
                ->first();

            abort_if(
                $payment && $payment->order->user_id !== $request->user()->id,
                403,
            );
        }

        return view($view, [
            'payment' => $payment,
            'order' => $payment?->order,
        ]);
    }
}
