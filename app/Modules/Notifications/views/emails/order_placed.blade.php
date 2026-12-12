<h1>Thank you for your order</h1>
<p>Your order {{ $data['order_number'] }} was received.</p>

<table>
    <thead>
        <tr><th>Item</th><th>Quantity</th><th>Price</th></tr>
    </thead>
    <tbody>
        @foreach ($data['items'] as $item)
            <tr>
                <td>{{ $item['product_name'] }}</td>
                <td>{{ $item['quantity'] }}</td>
                <td>PHP {{ $item['unit_price'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<p><strong>Total: PHP {{ $data['total'] }}</strong></p>
