<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Contracts\PaymentServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\View\View;
use UnexpectedValueException;

class PayAgainController extends Controller
{
    /** List the authenticated customer's pending online orders that can be paid again. */
    public function index(Request $request): View
    {
        $orders = Order::where('user_id', $request->user()->id)
            ->where('status', Order::PENDING)
            ->where('payment_method', 'online')
            ->latest()
            ->get();

        return view('payments::pending', compact('orders'));
    }

    /** Start a new online checkout session for an existing pending online order. */
    public function retry(
        Request $request,
        Order $order,
        PaymentServiceInterface $payments,
    ): RedirectResponse {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status !== Order::PENDING || $order->payment_method !== 'online') {
            return redirect()
                ->route('orders.index')
                ->with('error', 'Only pending online orders can be paid again.');
        }

        try {
            $payment = $payments->createPayment($order, 'online');
        } catch (ConnectionException|RequestException|UnexpectedValueException) {
            return back()->with('error', 'Could not start payment. Your order is still pending; please try again.');
        }

        if ($payment->checkout_url) {
            return redirect()->away($payment->checkout_url);
        }

        return back()->with('error', 'No checkout link was returned. Please try again.');
    }
}
