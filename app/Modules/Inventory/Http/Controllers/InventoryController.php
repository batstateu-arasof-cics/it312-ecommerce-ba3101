<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->orderBy('name')
            ->get();

        return view('inventory::index', compact('products'));
    }

    public function restock(Request $request, Product $product, InventoryService $inventory): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $inventory->restock($product, (int) $data['quantity'], (int) $request->user()->getAuthIdentifier());

        return redirect()
            ->route('admin.inventory.index')
            ->with('success', "{$product->name} restocked by {$data['quantity']} units.");
    }
}
