<?php

namespace Tests\Feature\Notifications;

use App\Events\OrderCancelled;
use App\Events\OrderPlaced;
use App\Events\OrderShipped;
use App\Events\PaymentConfirmed;
use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Notifications\Mail\OrderMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_order_event_sends_the_matching_mailable(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->createOrder($customer);
        $category = Category::firstOrCreate(
            ['slug' => 'coffee'],
            ['name' => 'Coffee'],
        );
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Group 8 Stock Alert',
            'slug' => 'group-8-stock-alert',
            'price' => 220,
            'stock' => 3,
            'is_active' => true,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Coffee',
            'quantity' => 2,
            'unit_price' => 220,
        ]);

        OrderPlaced::dispatch($order);

        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PAID,
            'amount' => $order->total,
        ]);
        PaymentConfirmed::dispatch($payment);

        OrderCancelled::dispatch($order);

        $shipment = Shipment::where('order_id', $order->id)->firstOrFail();
        $shipment->update([
            'courier' => 'J&T',
            'tracking_number' => 'TRACK123',
            'status' => 'shipped',
        ]);
        OrderShipped::dispatch($shipment);

        StockLow::dispatch($product);

        $expectedMailCount = 4 + User::where('role', 'admin')->count();
        Mail::assertSentCount($expectedMailCount);

        foreach (['order_placed', 'payment_confirmed', 'order_cancelled', 'order_shipped', 'stock_low'] as $template) {
            Mail::assertSent(OrderMail::class, function (OrderMail $mail) use ($template, $customer, $admin) {
                $recipient = $template === 'stock_low' ? $admin->email : $customer->email;

                return $mail->template === $template && $mail->hasTo($recipient);
            });
        }

        $this->assertDatabaseCount('notification_logs', $expectedMailCount);
    }

    private function createOrder(User $customer): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 440,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 590,
            'payment_method' => 'cod',
        ]);
    }
}
