<?php

namespace Tests\Feature\Inventory;

use App\Contracts\InventoryServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_inventory_page_lists_each_product_and_is_admin_only(): void
    {
        $this->get(route('admin.inventory.index'))
            ->assertRedirect(route('login'));

        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $this->actingAs($customer)
            ->get(route('admin.inventory.index'))
            ->assertForbidden();

        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $response = $this->actingAs($admin)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSeeText('Inventory stock');

        foreach (Product::all() as $product) {
            $response->assertSeeText($product->name)
                ->assertSeeText((string) $product->stock)
                ->assertSee(route('admin.inventory.restock', $product), false);
        }
    }

    public function test_restock_adds_stock_and_records_a_movement_for_the_admin(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $stockBefore = $product->stock;

        $this->actingAs($admin)
            ->post(route('admin.inventory.restock', $product), ['quantity' => 4])
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHas('success');

        $this->assertSame($stockBefore + 4, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'order_id' => null,
            'user_id' => $admin->id,
            'change' => 4,
            'reason' => 'restock',
        ]);
    }

    public function test_restock_rejects_non_positive_quantities(): void
    {
        $admin = User::where('email', 'admin@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $stockBefore = $product->stock;

        $this->actingAs($admin)
            ->post(route('admin.inventory.restock', $product), ['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->assertSame($stockBefore, $product->fresh()->stock);
        $this->assertSame(0, StockMovement::where('reason', 'restock')->count());
    }

    public function test_sale_deducts_stock_and_records_a_sale_movement(): void
    {
        $threshold = (int) config('inventory.low_stock_threshold');
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $startingStock = max(25, $threshold + 3);
        $product->update(['stock' => $startingStock]);

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => $product->price * 2,
            'total' => $product->price * 2,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'unit_price' => $product->price,
        ]);

        app(InventoryServiceInterface::class)->deductStock($order);

        $this->assertSame($startingStock - 2, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'order_id' => $order->id,
            'change' => -2,
            'reason' => 'sale',
        ]);
    }
}
