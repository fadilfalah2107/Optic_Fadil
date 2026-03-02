<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $totalSalesToday = Transaction::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->sum('total');

        $transactionCountToday = Transaction::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->count();

        $lowStockProducts = Product::where('is_active', true)
            ->whereColumn('stock', '<=', 'stock_min')
            ->orderBy('stock')
            ->get(['id', 'name', 'sku', 'stock', 'stock_min', 'category']);

        $recentTransactions = Transaction::with('user:id,name,employee_number')
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get(['id', 'invoice_number', 'customer_name', 'total', 'payment_method', 'created_at', 'user_id']);

        // Phase 2 metrics
        $newCustomersThisMonth = Customer::where('is_active', true)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $topProductsToday = DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereDate('transactions.created_at', $today)
            ->where('transactions.status', 'completed')
            ->selectRaw('transaction_items.product_name, SUM(transaction_items.quantity) as total_qty')
            ->groupBy('transaction_items.product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $weeklySales = collect(range(6, 0))->map(function ($daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);
            $result = DB::table('transactions')
                ->whereDate('created_at', $date)
                ->where('status', 'completed')
                ->selectRaw('COUNT(*) as count, SUM(total) as total')
                ->first();

            return [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('D, d M'),
                'count' => (int) ($result->count ?? 0),
                'total' => (float) ($result->total ?? 0),
            ];
        })->values();

        return response()->json([
            'total_sales_today' => (float) $totalSalesToday,
            'transaction_count_today' => $transactionCountToday,
            'low_stock_count' => $lowStockProducts->count(),
            'low_stock_products' => $lowStockProducts,
            'recent_transactions' => $recentTransactions,
            'new_customers_this_month' => $newCustomersThisMonth,
            'top_products_today' => $topProductsToday,
            'weekly_sales' => $weeklySales,
        ]);
    }
}
