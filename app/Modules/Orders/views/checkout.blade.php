@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
<h1 class="text-2xl font-bold mb-6">Checkout</h1>

<form method="POST" action="{{ route('checkout.store') }}" class="grid md:grid-cols-3 gap-8">
    @csrf
    <div class="md:col-span-2 space-y-6">
        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Shipping address</h2>
            @if ($addresses->isNotEmpty())
                <div class="space-y-2">
                @foreach ($addresses as $a)
                        <label class="flex gap-2 items-start">
                            <input type="radio" name="address_id" value="{{ $a->id }}"
                                   @checked($address && $address->id === $a->id)>
                            <span>
                                {{ $a->recipient }} · {{ $a->phone }}
                                <span class="block text-sm text-gray-600">{{ $a->fullAddress() }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" formmethod="get" formaction="{{ route('checkout.show') }}"
                        class="mt-3 text-sm underline">Use this address (update shipping fee)</button>
            @else
                <p class="text-sm text-gray-600">No saved address yet.</p>
            @endif
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Payment method</h2>
            <label class="flex gap-2"><input type="radio" name="payment_method" value="cod" @checked($paymentMethod !== 'online')> Cash on delivery</label>
            <label class="flex gap-2"><input type="radio" name="payment_method" value="online" @checked($paymentMethod === 'online')>Pay online (GCash / card)</label>
        </section>

        <section class="bg-white rounded shadow p-4">
            <h2 class="font-semibold mb-2">Voucher</h2>
            <div class="flex gap-2">
                <input name="voucher_code" value="{{ old('voucher_code', $voucherCode) }}" placeholder="Voucher code" class="border rounded px-3 py-2">
                <button type="submit" formmethod="get" formaction="{{ route('checkout.show') }}"
                        class="border rounded px-4 py-2">Apply</button>
              </div>
            @if ($voucherCode)
                @if ($discount > 0)
                    <p class="text-sm text-green-700 mt-2">Voucher applied: -₱{{ number_format($discount, 2) }}</p>
                @else
                    <p class="text-sm text-red-600 mt-2">This voucher is not valid.</p>
                @endif
            @endif   
        </section>
    </div>

    <aside class="bg-white rounded shadow p-4 h-fit">
        <h2 class="font-semibold mb-3">Order summary</h2>
        <ul class="text-sm space-y-1 mb-3">
            @foreach ($items as $item)
                <li class="flex justify-between"><span>{{ $item->product->name }} × {{ $item->quantity }}</span><span>₱{{ number_format($item->lineTotal(), 2) }}</span></li>
            @endforeach
        </ul>
        <div class="border-t pt-3 text-sm space-y-1">
            <p class="flex justify-between"><span>Subtotal</span><span>₱{{ number_format($subtotal, 2) }}</span></p>
            @if ($discount > 0)
                <p class="flex justify-between"><span>Discount</span><span>-₱{{ number_format($discount, 2) }}</span></p>
        @endif
        <p class="flex justify-between"><span>Shipping</span><span>₱{{ number_format($shippingFee, 2) }}</span></p>
        <p class="flex justify-between font-bold text-base"><span>Total</span><span>₱{{ number_format($subtotal - $discount + $shippingFee, 2) }}</span></p>
        </div>
        <button class="w-full mt-4 bg-gray-900 text-white rounded py-2">Place order</button>
    </aside>
</form>
@endsection
