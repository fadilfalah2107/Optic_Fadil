<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['user:id,name,employee_number', 'items'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_number', 'like', "%{$request->search}%")
                  ->orWhere('customer_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $transactions = $query->paginate($request->get('per_page', 20));

        return response()->json($transactions);
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'payment_method' => 'required|in:tunai,transfer,qris',
            'discount_amount' => 'numeric|min:0',
            'cash_received' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.discount_pct' => 'numeric|min:0|max:100',
        ]);

        return DB::transaction(function () use ($request) {
            $items = [];
            $subtotal = 0;

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                if (!$product->is_active) {
                    throw new \Exception("Produk {$product->name} tidak aktif.");
                }

                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Stok {$product->name} tidak mencukupi. Tersedia: {$product->stock}");
                }

                $discountPct = $item['discount_pct'] ?? 0;
                $itemSubtotal = $product->sell_price * $item['quantity'] * (1 - $discountPct / 100);

                $items[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->sell_price,
                    'discount_pct' => $discountPct,
                    'subtotal' => $itemSubtotal,
                ];

                $subtotal += $itemSubtotal;
            }

            $discountAmount = $request->get('discount_amount', 0);
            $total = $subtotal - $discountAmount;

            $changeAmount = null;
            if ($request->payment_method === 'tunai' && $request->cash_received !== null) {
                $changeAmount = $request->cash_received - $total;
            }

            // Generate invoice number
            $date = Carbon::now()->format('Ymd');
            $lastInvoice = Transaction::whereDate('created_at', Carbon::today())
                ->orderBy('id', 'desc')
                ->first();

            $sequence = 1;
            if ($lastInvoice) {
                $parts = explode('-', $lastInvoice->invoice_number);
                $sequence = (int) end($parts) + 1;
            }

            $invoiceNumber = 'TRX-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

            $transaction = Transaction::create([
                'invoice_number' => $invoiceNumber,
                'user_id' => $request->user()->id,
                'customer_name' => $request->customer_name,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'payment_method' => $request->payment_method,
                'cash_received' => $request->cash_received,
                'change_amount' => $changeAmount,
                'status' => 'completed',
                'notes' => $request->notes,
            ]);

            foreach ($items as $item) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_pct' => $item['discount_pct'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['product']->decrement('stock', $item['quantity']);

                StockMovement::create([
                    'product_id' => $item['product']->id,
                    'user_id' => $request->user()->id,
                    'type' => 'out',
                    'quantity' => $item['quantity'],
                    'reference_type' => 'transaction',
                    'reference_id' => $transaction->id,
                    'note' => "Penjualan #{$invoiceNumber}",
                ]);
            }

            return response()->json(
                $transaction->load(['user:id,name,employee_number', 'items']),
                201
            );
        });
    }

    public function show(Transaction $transaction)
    {
        return response()->json(
            $transaction->load(['user:id,name,employee_number', 'items.product:id,name,sku'])
        );
    }

    public function cancel(Request $request, Transaction $transaction)
    {
        if ($transaction->status === 'cancelled') {
            return response()->json(['message' => 'Transaksi sudah dibatalkan.'], 422);
        }

        DB::transaction(function () use ($request, $transaction) {
            $transaction->update(['status' => 'cancelled']);

            foreach ($transaction->items as $item) {
                $item->product->increment('stock', $item->quantity);

                StockMovement::create([
                    'product_id' => $item->product_id,
                    'user_id' => $request->user()->id,
                    'type' => 'in',
                    'quantity' => $item->quantity,
                    'reference_type' => 'cancellation',
                    'reference_id' => $transaction->id,
                    'note' => "Pembatalan transaksi #{$transaction->invoice_number}",
                ]);
            }
        });

        return response()->json(['message' => 'Transaksi berhasil dibatalkan.']);
    }
}
