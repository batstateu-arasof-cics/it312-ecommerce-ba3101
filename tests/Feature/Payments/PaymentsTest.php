<?php

namespace Tests\Feature\Payments;

use App\Events\PaymentConfirmed;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customer_can_check_out_online_using_mock_gateway(): void
    {
        Http::fake([
            '*/v1/checkouts' => Http::response([
                'id' => 'cs_fake_123456',
                'checkout_url' => 'http://localhost:9000/pay/cs_fake_123456',
                'status' => 'open',
            ], 201),
        ]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add', $product), ['quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), ['payment_method' => 'online']);

        $response->assertRedirect('http://localhost:9000/pay/cs_fake_123456');

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/checkouts')
            && $request->hasHeader('Authorization', 'Bearer '.config('services.payment_gateway.secret'))
            && $request['success_url'] === url('/payments/success')
            && $request['cancel_url'] === url('/payments/failed')
            && $request['webhook_url'] === url('/payments/webhook'));

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'gateway_reference' => 'cs_fake_123456',
            'checkout_url' => 'http://localhost:9000/pay/cs_fake_123456',
        ]);
    }

    public function test_return_pages_show_order_number_and_status_for_owner_only(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $otherUser = User::factory()->create();

        [$order, $payment] = $this->createOnlineOrderAndPayment($customer, 'cs_return_001');

        $this->get(route('payments.success', ['checkout_id' => 'cs_return_001']))
            ->assertRedirect(route('login'));

        $this->actingAs($customer)
            ->get(route('payments.success', ['checkout_id' => 'cs_return_001']))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee('Pending');

        $this->actingAs($customer)
            ->get(route('payments.failed', ['checkout_id' => 'cs_return_001']))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee('Pending');

        $this->actingAs($otherUser)
            ->get(route('payments.success', ['checkout_id' => 'cs_return_001']))
            ->assertForbidden();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_webhook_rejects_missing_or_invalid_signature(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [, $payment] = $this->createOnlineOrderAndPayment($customer, 'cs_bad_sig');

        $payload = [
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'cs_bad_sig',
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => 'paid',
            ],
        ];

        $this->postWebhook($payload, null)->assertUnauthorized();
        $this->postWebhook($payload, 'invalid-signature')->assertUnauthorized();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
    }

    public function test_valid_paid_webhook_updates_payment_once_and_marks_order_paid(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [$order, $payment] = $this->createOnlineOrderAndPayment($customer, 'cs_paid_001');

        $payload = [
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'cs_paid_001',
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => 'paid',
            ],
        ];

        $this->postSignedWebhook($payload)->assertOk()->assertJson(['received' => true]);

        $payment->refresh();
        $order->refresh();

        $this->assertSame(Payment::PAID, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(Order::PAID, $order->status);
    }

    public function test_repeated_webhook_does_not_dispatch_payment_confirmed_twice(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [, $payment] = $this->createOnlineOrderAndPayment($customer, 'cs_repeat_001');

        $payload = [
            'type' => 'checkout.paid',
            'data' => [
                'id' => 'cs_repeat_001',
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => 'paid',
            ],
        ];

        $this->postSignedWebhook($payload)->assertOk();
        $this->postSignedWebhook($payload)->assertOk();

        Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
        $this->assertSame(Payment::PAID, $payment->fresh()->status);
    }

    public function test_failed_webhook_marks_payment_failed_and_does_not_confirm_order(): void
    {
        Event::fake([PaymentConfirmed::class]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        [$order, $payment] = $this->createOnlineOrderAndPayment($customer, 'cs_failed_001');

        $payload = [
            'type' => 'checkout.failed',
            'data' => [
                'id' => 'cs_failed_001',
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => 'failed',
            ],
        ];

        $this->postSignedWebhook($payload)->assertOk();
        $this->postSignedWebhook(array_merge($payload, ['type' => 'checkout.paid']))->assertOk();

        Event::assertNotDispatched(PaymentConfirmed::class);
        $this->assertSame(Payment::FAILED, $payment->fresh()->status);
        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    /** @return array{0: Order, 1: Payment} */
    private function createOnlineOrderAndPayment(User $customer, string $gatewayReference): array
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 220.00,
            'discount' => 0.00,
            'shipping_fee' => 150.00,
            'total' => 370.00,
            'payment_method' => 'online',
        ]);

        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => $order->total,
            'gateway_reference' => $gatewayReference,
            'checkout_url' => 'http://localhost:9000/pay/'.$gatewayReference,
        ]);

        return [$order, $payment];
    }

    private function postSignedWebhook(array $payload): TestResponse
    {
        $rawBody = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = app(GatewayClient::class)->expectedSignature($rawBody);

        return $this->postWebhook($payload, $signature, $rawBody);
    }

    private function postWebhook(array $payload, ?string $signature, ?string $rawBody = null): TestResponse
    {
        $body = $rawBody ?? json_encode($payload, JSON_THROW_ON_ERROR);
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ];

        if ($signature !== null) {
            $server['HTTP_X_MOCK_SIGNATURE'] = $signature;
        }

        return $this->call('POST', route('payments.webhook'), [], [], [], $server, $body);
    }
}
