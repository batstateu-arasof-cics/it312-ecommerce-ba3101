<?php

namespace App\Modules\Inventory\Services;

use App\Contracts\InventoryServiceInterface;
use App\Events\StockLow;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService implements InventoryServiceInterface
{
    public function deductStock(Order $order): void
    {
        $lowStockProducts = DB::transaction(function () use ($order): array {
            $lowStockProducts = [];
            $threshold = config('inventory.low_stock_threshold');

            foreach ($order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $product->decrement('stock', min($item->quantity, $product->stock));

                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'change' => -$item->quantity,
                    'reason' => 'sale',
                ]);

                if ($product->stock <= $threshold) {
                    $lowStockProducts[$product->id] = $product;
                }
            }

            return $lowStockProducts;
        });

        foreach ($lowStockProducts as $product) {
            StockLow::dispatch($product);
        }
    }

    public function restoreStock(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->getKey());

            if (StockMovement::query()
                ->where('order_id', $lockedOrder->id)
                ->where('reason', 'cancel')
                ->exists()) {
                return;
            }

            foreach ($lockedOrder->items()->orderBy('id')->get() as $item) {
                $product = Product::query()->lockForUpdate()->find($item->product_id);

                if (! $product) {
                    continue;
                }

                $product->increment('stock', $item->quantity);

                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $lockedOrder->id,
                    'change' => $item->quantity,
                    'reason' => 'cancel',
                ]);
            }
        });
    }

    public function lowStock(): Collection
    {
        return Product::active()
            ->where('stock', '<=', config('inventory.low_stock_threshold'))
            ->orderBy('stock')
            ->get();
    }

    public function restock(Product $product, int $quantity, int $userId): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Restock quantity must be greater than zero.');
        }

        DB::transaction(function () use ($product, $quantity, $userId): void {
            $lockedProduct = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->getKey());

            $lockedProduct->increment('stock', $quantity);

            StockMovement::create([
                'product_id' => $lockedProduct->id,
                'user_id' => $userId,
                'change' => $quantity,
                'reason' => 'restock',
            ]);
        });
    }
}
