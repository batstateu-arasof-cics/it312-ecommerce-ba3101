<?php

namespace Tests\Feature\Inventory;

use App\Contracts\InventoryServiceInterface;
use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LowStockEventTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_sale_fires_stock_low_once_for_each_product_at_or_below_threshold(): void
    {
        Event::fake([StockLow::class]);

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $products = Product::limit(2)->get();
        $this->assertCount(2, $products);

        $threshold = config('inventory.low_stock_threshold');
        $lowStockProduct = $products[0];
        $aboveThresholdProduct = $products[1];
        $lowStockProduct->update(['stock' => $threshold + 2]);
        $aboveThresholdProduct->update(['stock' => $threshold + 4]);

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 400,
            'total' => 400,
        ]);

        $order->items()->createMany([
            [
                'product_id' => $lowStockProduct->id,
                'product_name' => $lowStockProduct->name,
                'quantity' => 1,
                'unit_price' => $lowStockProduct->price,
            ],
            [
                'product_id' => $lowStockProduct->id,
                'product_name' => $lowStockProduct->name,
                'quantity' => 1,
                'unit_price' => $lowStockProduct->price,
            ],
            [
                'product_id' => $aboveThresholdProduct->id,
                'product_name' => $aboveThresholdProduct->name,
                'quantity' => 1,
                'unit_price' => $aboveThresholdProduct->price,
            ],
        ]);

        app(InventoryServiceInterface::class)->deductStock($order);

        $this->assertSame($threshold, $lowStockProduct->fresh()->stock);
        $this->assertSame($threshold + 3, $aboveThresholdProduct->fresh()->stock);
        $this->assertCount(1, Event::dispatched(StockLow::class));
        Event::assertDispatched(StockLow::class, function (StockLow $event) use ($lowStockProduct, $threshold): bool {
            return $event->product->is($lowStockProduct)
                && $event->product->stock === $threshold;
        });
    }
}
