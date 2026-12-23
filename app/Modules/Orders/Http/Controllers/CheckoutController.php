<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\CartServiceInterface;
use App\Contracts\OrderServiceInterface;
use App\Contracts\PaymentServiceInterface;
use App\Contracts\ShippingServiceInterface;
use App\Contracts\UserServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Users\Models\Address;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(
        Request $request,
        CartServiceInterface $cart,
        UserServiceInterface $users,
        ShippingServiceInterface $shipping,
        VoucherServiceInterface $vouchers,
    ) {
        $userId = $request->user()->id;
        $items = $cart->getItems($userId);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        // Stretch: address picker (the chosen address comes back as ?address_id=)
        $addresses = Address::where('user_id', $userId)->get();
        $address = $request->filled('address_id')
            ? $addresses->firstWhere('id', (int) $request->input('address_id'))
            : null;
        $address ??= $users->getDefaultAddress($userId);

        $subtotal = $cart->getSubtotal($userId);
        $shippingFee = $shipping->getShippingFee($address);

        // Stretch: voucher preview (the "Apply" button reloads this page with ?voucher_code=)
        $voucherCode = $request->input('voucher_code');
        $discount = $voucherCode ? $vouchers->apply($voucherCode, $subtotal) : 0;
        $paymentMethod = $request->input('payment_method', 'cod');
        
        $address = $users->getDefaultAddress($userId);
        $subtotal = $cart->getSubtotal($userId);
        $shippingFee = $shipping->getShippingFee($address);

        return view('orders::checkout', compact('items', 'address', 'subtotal', 'shippingFee', 'voucherCode', 'discount', 'paymentMethod'));
    }

    public function store(Request $request, OrderServiceInterface $orders, PaymentServiceInterface $payments)
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:cod,online'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'address_id' => ['nullable', 'integer'],                      
        ]);

        // TODO (Orders team): re-check stock for every item before creating the order (CatalogServiceInterface::isAvailable)
         try {
            $order = $orders->createFromCart($request->user()->id, $data);
         } catch (RuntimeException $e) { // empty cart or not enough stock
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }
        
        $payment = $payments->createPayment($order, $data['payment_method']);

        if ($payment->checkout_url) {
            return redirect()->away($payment->checkout_url); // online payment (Payments team)
        }

        return redirect()->route('orders.index')->with('success', 'Order '.$order->number().' placed.');
    }
}
