<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentReturnController extends Controller
{
    public function success(Request $request): View
    {
        $payment = $this->findOwnedPayment($request);

        return view('payments::success', [
            'payment' => $payment,
            'order' => $payment?->order,
        ]);
    }

    public function failed(Request $request): View
    {
        $payment = $this->findOwnedPayment($request);

        return view('payments::failed', [
            'payment' => $payment,
            'order' => $payment?->order,
        ]);
    }

    private function findOwnedPayment(Request $request): ?Payment
    {
        $checkoutId = $request->query('checkout_id');

        if (! is_string($checkoutId) || $checkoutId === '') {
            return null;
        }

        return Payment::with('order')
            ->where('gateway_reference', $checkoutId)
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
            ->first();
    }
}
