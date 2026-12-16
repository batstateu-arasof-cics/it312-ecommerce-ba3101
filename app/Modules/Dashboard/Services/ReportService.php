<?php

namespace App\Modules\Dashboard\Services;

use App\Contracts\ReportServiceInterface;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;

class ReportService implements ReportServiceInterface
{
    public function salesSummary(?string $from = null, ?string $to = null): array
    {
        $orders = Order::query()
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $ordersByStatus = (clone $orders)
            ->select('status')
            ->selectRaw('COUNT(*) as order_count')
            ->groupBy('status')
            ->pluck('order_count', 'status')
            ->all();
        $ordersByStatus = array_map(
            static fn ($count): int => (int) $count,
            array_replace(array_fill_keys(Order::STATUSES, 0), $ordersByStatus)
        );

        $salesOrders = (clone $orders)->where('status', '!=', Order::CANCELLED);
        $topProducts = Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', Order::CANCELLED)
            ->when($from, fn ($q) => $q->whereDate('orders.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('orders.created_at', '<=', $to))
            ->select('products.id', 'products.name')
            ->selectRaw('SUM(order_items.quantity) as quantity_sold')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('quantity_sold')
            ->orderBy('products.name')
            ->limit(5)
            ->get();

        // TODO (Dashboard team): average_order_value

        return [
            'total_sales' => (float) (clone $salesOrders)->sum('total'),
            'order_count' => (clone $salesOrders)->count(),
            'orders_by_status' => $ordersByStatus,
            'top_products' => $topProducts,
        ];
    }
}
