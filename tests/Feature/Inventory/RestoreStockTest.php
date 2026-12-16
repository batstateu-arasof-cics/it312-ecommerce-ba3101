<?php

namespace Tests\Feature\Inventory;

use App\Contracts\InventoryServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreStockTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_cancellation_restores_each_order_item_only_once(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $products = Product::limit(2)->get();
        $this->assertCount(2, $products);

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::CANCELLED,
            'subtotal' => 500,
            'total' => 500,
        ]);

        $quantities = [2, 3];
        $stockBeforeRestore = [];
        foreach ($products as $index => $product) {
            $stockBeforeRestore[$product->id] = $product->stock;
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantities[$index],
                'unit_price' => $product->price,
            ]);
        }

        $inventory = app(InventoryServiceInterface::class);
        $inventory->restoreStock($order);
        $inventory->restoreStock($order->fresh());

        foreach ($products as $index => $product) {
            $this->assertSame(
                $stockBeforeRestore[$product->id] + $quantities[$index],
                $product->fresh()->stock
            );
            $this->assertDatabaseHas('stock_movements', [
                'product_id' => $product->id,
                'order_id' => $order->id,
                'change' => $quantities[$index],
                'reason' => 'cancel',
            ]);
        }

        $this->assertDatabaseCount('stock_movements', count($products));
    }
}
