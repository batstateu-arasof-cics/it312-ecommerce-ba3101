<?php

namespace Tests\Feature\Dashboard;

use App\Contracts\ReportServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardMustOneTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_sales_summary_counts_statuses_and_returns_the_top_five_products_sold(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $products = Product::orderBy('id')->take(7)->get();
        $this->assertCount(7, $products);

        foreach ($products->take(6) as $index => $product) {
            $this->createOrderWithItem($customer, $product, Order::PENDING, $index + 1, 100);
        }

        $this->createOrderWithItem($customer, $products[0], Order::PAID, 7, 200);
        $this->createOrderWithItem($customer, $products[6], Order::CANCELLED, 100, 500);

        $summary = app(ReportServiceInterface::class)->salesSummary();
        $expectedStatuses = array_combine(Order::STATUSES, [6, 1, 0, 0, 1]);

        $this->assertSame($expectedStatuses, $summary['orders_by_status']);
        $this->assertSame(7, $summary['order_count']);
        $this->assertSame(800.0, $summary['total_sales']);
        $this->assertCount(5, $summary['top_products']);
        $this->assertSame(
            [$products[0]->id, $products[5]->id, $products[4]->id, $products[3]->id, $products[2]->id],
            $summary['top_products']->pluck('id')->all()
        );
        $this->assertSame(
            [8, 6, 5, 4, 3],
            $summary['top_products']->pluck('quantity_sold')->map(static fn ($quantity): int => (int) $quantity)->all()
        );
    }

    public function test_dashboard_renders_status_counts_and_top_products(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $this->createOrderWithItem($customer, $product, Order::PENDING, 3, 300);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Orders by status')
            ->assertSeeText('Pending')
            ->assertSeeText($product->name)
            ->assertSeeText('3 sold');
    }

    private function createOrderWithItem(
        User $customer,
        Product $product,
        string $status,
        int $quantity,
        int $total
    ): Order {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => $total,
            'total' => $total,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $quantity,
            'unit_price' => $product->price,
        ]);

        return $order;
    }
}
