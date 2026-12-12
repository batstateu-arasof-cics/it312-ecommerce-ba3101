<?php

namespace Tests\Feature\Shipping;

use App\Events\OrderPlaced;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Shipping\database\seeders\ShippingRateSeeder;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Services\ShippingService;
use App\Modules\Users\Models\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipping_fee_uses_province_then_region_then_default(): void
    {
        app(ShippingRateSeeder::class)->run();
        $customer = User::factory()->create(['role' => 'customer']);

        $provinceAddress = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Customer',
            'phone' => '09171234567',
            'street' => 'Main Street',
            'city' => 'Batangas City',
            'province' => 'Batangas',
            'region' => 'CALABARZON',
        ]);
        $regionAddress = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Customer',
            'phone' => '09171234567',
            'street' => 'Main Street',
            'city' => 'Lucena',
            'province' => 'Quezon',
            'region' => 'CALABARZON',
        ]);
        $defaultAddress = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Customer',
            'phone' => '09171234567',
            'street' => 'Main Street',
            'city' => 'Cebu City',
            'province' => 'Cebu',
            'region' => 'Central Visayas',
        ]);

        $shipping = app(ShippingService::class);

        $this->assertSame(120.0, $shipping->getShippingFee($provinceAddress));
        $this->assertSame(160.0, $shipping->getShippingFee($regionAddress));
        $this->assertSame(150.0, $shipping->getShippingFee($defaultAddress));
    }

    public function test_order_placed_creates_one_preparing_shipment(): void
    {
        Mail::fake();
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);

        OrderPlaced::dispatch($order);
        OrderPlaced::dispatch($order);

        $this->assertDatabaseCount('shipments', 1);
        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);
    }

    public function test_admin_can_mark_a_shipment_as_shipped(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer, Order::PAID);
        $shipment = Shipment::create([
            'order_id' => $order->id,
            'status' => 'preparing',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.shipments.ship', $shipment), [
                'courier' => 'J&T',
                'tracking_number' => 'TRACK123',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'status' => 'shipped',
            'courier' => 'J&T',
            'tracking_number' => 'TRACK123',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::SHIPPED,
        ]);
    }

    public function test_tracking_page_is_owner_only(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        Shipment::create([
            'order_id' => $order->id,
            'courier' => 'J&T',
            'tracking_number' => 'TRACK123',
            'status' => 'shipped',
        ]);

        $this->actingAs($customer)
            ->get(route('shipping.tracking', $order))
            ->assertOk()
            ->assertSee('TRACK123');

        $this->actingAs($otherCustomer)
            ->get(route('shipping.tracking', $order))
            ->assertForbidden();
    }

    private function createOrder(User $customer, string $status = Order::PENDING): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => 440,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 590,
            'payment_method' => 'cod',
        ]);
    }
}
