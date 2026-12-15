<?php

namespace Tests\Feature\Payments;

use App\Contracts\PaymentServiceInterface;
use App\Events\PaymentConfirmed;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Exceptions\CheckoutCreationFailed;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_paymongo_checkout_uses_order_total_and_returns_checkout_url(): void
    {
        config([
            'services.payment_gateway.driver' => 'paymongo',
            'services.payment_gateway.secret' => 'sk_test_example',
            'services.payment_gateway.paymongo_url' => 'https://api.paymongo.com',
        ]);
        Http::fake([
            'https://api.paymongo.com/v2/checkout_sessions' => Http::response([
                'data' => [
                    'id' => 'cs_test_123',
                    'attributes' => ['checkout_url' => 'https://checkout.test/session'],
                ],
            ], 201),
        ]);

        $order = $this->makeOrder(User::factory()->create());
        $payment = app(PaymentServiceInterface::class)->createPayment($order, 'online');

        $this->assertSame('cs_test_123', $payment->gateway_reference);
        $this->assertSame('https://checkout.test/session', $payment->checkout_url);
        Http::assertSent(function (Request $request): bool {
            $body = json_decode($request->body(), true);

            return $request->url() === 'https://api.paymongo.com/v2/checkout_sessions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('sk_test_example:'))
                && data_get($body, 'data.attributes.line_items.0.amount') === 12450
                && data_get($body, 'data.attributes.line_items.0.currency') === 'PHP';
        });
    }

    public function test_customer_can_retry_only_their_pending_online_order(): void
    {
        config([
            'services.payment_gateway.driver' => 'mock',
            'services.payment_gateway.url' => 'https://mock.test',
        ]);
        Http::fake([
            'https://mock.test/v1/checkouts' => Http::response([
                'id' => 'mock_checkout_1',
                'checkout_url' => 'https://checkout.test/mock',
            ], 201),
        ]);

        $owner = User::factory()->create();
        $order = $this->makeOrder($owner);

        $this->actingAs(User::factory()->create())
            ->post(route('payments.retry', $order))
            ->assertForbidden();
        $this->assertDatabaseCount('payments', 0);

        $this->actingAs($owner)
            ->post(route('payments.retry', $order))
            ->assertRedirect('https://checkout.test/mock');
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'gateway_reference' => 'mock_checkout_1',
            'status' => Payment::PENDING,
        ]);
    }

    public function test_checkout_creation_failure_is_reported_without_changing_the_orders_controller(): void
    {
        config([
            'services.payment_gateway.driver' => 'paymongo',
            'services.payment_gateway.secret' => 'sk_test_example',
            'services.payment_gateway.paymongo_url' => 'https://api.paymongo.com',
        ]);
        Http::fake([
            'https://api.paymongo.com/v2/checkout_sessions' => Http::response(['errors' => []], 503),
        ]);

        $order = $this->makeOrder(User::factory()->create());
        Route::middleware('web')->get('/payments-test/checkout-failure', function () use ($order): void {
            app(PaymentServiceInterface::class)->createPayment($order, 'online');
        });

        $this->get('/payments-test/checkout-failure')
            ->assertRedirect(route('payments.pending'))
            ->assertSessionHas('error', CheckoutCreationFailed::USER_MESSAGE);
        $this->getJson('/payments-test/checkout-failure')
            ->assertStatus(502)
            ->assertJson(['message' => CheckoutCreationFailed::USER_MESSAGE]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => Payment::FAILED,
        ]);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_retry_shows_a_clear_message_when_checkout_creation_fails(): void
    {
        config([
            'services.payment_gateway.driver' => 'mock',
            'services.payment_gateway.url' => 'https://mock.test',
        ]);
        Http::fake([
            'https://mock.test/v1/checkouts' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $owner = User::factory()->create();
        $order = $this->makeOrder($owner);

        $this->actingAs($owner)
            ->from(route('payments.pending'))
            ->post(route('payments.retry', $order))
            ->assertRedirect(route('payments.pending'))
            ->assertSessionHas('error', CheckoutCreationFailed::USER_MESSAGE);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'status' => Payment::FAILED,
        ]);
    }

    public function test_signed_paymongo_paid_webhook_is_idempotent(): void
    {
        config([
            'services.payment_gateway.driver' => 'paymongo',
            'services.payment_gateway.webhook_secret' => 'whsk_test_example',
        ]);

        $order = $this->makeOrder(User::factory()->create());
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => $order->total,
            'gateway_reference' => 'cs_test_paid',
        ]);
        $body = json_encode([
            'data' => [
                'type' => 'checkout_session.payment.paid',
                'data' => [
                    'id' => 'cs_test_paid',
                    'attributes' => ['reference_number' => 'PAY-'.$payment->id],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $timestamp = '1710000000';
        $testSignature = hash_hmac('sha256', $timestamp.'.'.$body, 'whsk_test_example');
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => 't='.$timestamp.',te='.$testSignature.',li=unused',
        ];
        $dispatchCount = 0;
        Event::listen(PaymentConfirmed::class, function () use (&$dispatchCount): void {
            $dispatchCount++;
        });

        $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => 't='.$timestamp.',te=invalid,li=unused',
        ], $body)->assertUnauthorized();

        $this->call('POST', route('payments.webhook'), [], [], [], $server, $body)->assertOk();
        $this->call('POST', route('payments.webhook'), [], [], [], $server, $body)->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::PAID,
        ]);
        $this->assertSame(Order::PAID, $order->fresh()->status);
        $this->assertSame(1, $dispatchCount);
    }

    public function test_signed_mock_webhook_still_confirms_payment(): void
    {
        config([
            'services.payment_gateway.driver' => 'mock',
            'services.payment_gateway.webhook_secret' => 'whsec_mock_test',
        ]);
        $order = $this->makeOrder(User::factory()->create());
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => $order->total,
            'gateway_reference' => 'mock_checkout_paid',
        ]);
        $body = json_encode([
            'type' => 'checkout.paid',
            'data' => ['id' => 'mock_checkout_paid'],
        ], JSON_THROW_ON_ERROR);
        $signature = app(GatewayClient::class)->expectedSignature($body);

        $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_MOCK_SIGNATURE' => $signature,
        ], $body)->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::PAID,
        ]);
        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_signed_paymongo_checkout_resource_confirms_paid_payment(): void
    {
        config([
            'services.payment_gateway.driver' => 'paymongo',
            'services.payment_gateway.webhook_secret' => 'whsk_test_example',
        ]);
        $order = $this->makeOrder(User::factory()->create());
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => $order->total,
            'gateway_reference' => 'cs_test_resource',
        ]);
        $body = json_encode([
            'id' => 'cs_test_resource',
            'type' => 'checkout_session',
            'attributes' => [
                'payments' => [
                    ['attributes' => ['status' => 'paid']],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $timestamp = '1710000000';
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'whsk_test_example');

        $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => 't='.$timestamp.',te='.$signature.',li=',
        ], $body)->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::PAID,
        ]);
        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_signed_paymongo_event_envelope_uses_nested_event_type(): void
    {
        config([
            'services.payment_gateway.driver' => 'paymongo',
            'services.payment_gateway.webhook_secret' => 'whsk_test_example',
        ]);
        $order = $this->makeOrder(User::factory()->create());
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => $order->total,
            'gateway_reference' => 'cs_test_nested_event',
        ]);
        $body = json_encode([
            'data' => [
                'id' => 'evt_test_nested',
                'type' => 'event',
                'attributes' => [
                    'type' => 'checkout_session.payment.paid',
                    'data' => [
                        'id' => 'cs_test_nested_event',
                        'type' => 'checkout_session',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
        $timestamp = '1710000000';
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, 'whsk_test_example');

        $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => 't='.$timestamp.',te='.$signature.',li=',
        ], $body)->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => Payment::PAID,
        ]);
        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_payment_return_pages_show_only_the_owners_order(): void
    {
        $owner = User::factory()->create();
        $order = $this->makeOrder($owner);

        $this->actingAs($owner)
            ->get(route('payments.success', $order))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee('Status:');
        $this->actingAs($owner)
            ->get(route('payments.failed', $order))
            ->assertOk()
            ->assertSee($order->number());
        $this->actingAs(User::factory()->create())
            ->get(route('payments.success', $order))
            ->assertNotFound();
    }

    private function makeOrder(User $user): Order
    {
        return Order::create([
            'user_id' => $user->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'discount' => 0,
            'shipping_fee' => 24.50,
            'total' => 124.50,
            'payment_method' => 'online',
        ]);
    }
}
