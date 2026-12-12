<h1>Payment confirmed</h1>
<p>Your payment for order {{ $data['order_number'] }} was confirmed.</p>
<p>Amount: PHP {{ $data['amount'] }}</p>
<p>Payment method: {{ ucfirst($data['payment_method']) }}</p>
