@if ($order->status === \App\Modules\Orders\Models\Order::PENDING && $order->payment_method === 'online')
    <form method="POST" action="{{ route('payments.retry', $order) }}" class="inline">
        @csrf
        <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2 text-sm">
            Pay again
        </button>
    </form>
@endif
