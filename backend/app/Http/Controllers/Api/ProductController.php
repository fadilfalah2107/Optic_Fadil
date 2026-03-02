<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('brand')) {
            $query->where('brand', 'like', "%{$request->brand}%");
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('sku', 'like', "%{$request->search}%");
            });
        }

        // Exact SKU lookup — untuk barcode scanner
        if ($request->filled('sku')) {
            $query->where('sku', $request->sku);
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('stock', '<=', 'stock_min');
        }

        if (!$request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        $products = $query->orderBy('name')->paginate($request->get('per_page', 20));

        return response()->json($products);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku',
            'category' => 'required|in:Frame,Lensa,Softlens,Aksesoris,Cairan',
            'brand' => 'required|string|max:100',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'stock' => 'integer|min:0',
            'stock_min' => 'integer|min:0',
        ]);

        $product = Product::create($request->only([
            'name', 'sku', 'category', 'brand', 'buy_price', 'sell_price', 'stock', 'stock_min',
        ]));

        if ($product->stock > 0) {
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => 'in',
                'quantity' => $product->stock,
                'note' => 'Stok awal produk baru',
            ]);
        }

        return response()->json($product, 201);
    }

    public function show(Product $product)
    {
        return response()->json($product);
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name' => 'string|max:255',
            'sku' => 'string|unique:products,sku,' . $product->id,
            'category' => 'in:Frame,Lensa,Softlens,Aksesoris,Cairan',
            'brand' => 'string|max:100',
            'buy_price' => 'numeric|min:0',
            'sell_price' => 'numeric|min:0',
            'stock_min' => 'integer|min:0',
            'is_active' => 'boolean',
        ]);

        $product->update($request->only([
            'name', 'sku', 'category', 'brand', 'buy_price', 'sell_price', 'stock_min', 'is_active',
        ]));

        return response()->json($product);
    }

    public function destroy(Product $product)
    {
        $product->update(['is_active' => false]);

        return response()->json(['message' => 'Produk dinonaktifkan.']);
    }

    public function adjustStock(Request $request, Product $product)
    {
        $request->validate([
            'type' => 'required|in:in,out',
            'quantity' => 'required|integer|min:1',
            'note' => 'required|string|max:255',
        ]);

        if ($request->type === 'out' && $product->stock < $request->quantity) {
            return response()->json(['message' => 'Stok tidak mencukupi.'], 422);
        }

        if ($request->type === 'in') {
            $product->increment('stock', $request->quantity);
        } else {
            $product->decrement('stock', $request->quantity);
        }

        StockMovement::create([
            'product_id' => $product->id,
            'user_id' => $request->user()->id,
            'type' => $request->type,
            'quantity' => $request->quantity,
            'note' => $request->note,
            'reference_type' => 'manual',
        ]);

        return response()->json([
            'message' => 'Stok berhasil diperbarui.',
            'stock' => $product->fresh()->stock,
        ]);
    }
}
