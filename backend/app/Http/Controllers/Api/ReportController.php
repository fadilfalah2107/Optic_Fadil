<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ReportExport;

class ReportController extends Controller
{
    private function dateRange(Request $request): array
    {
        $from = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->startOfMonth();

        $to = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();

        return [$from, $to];
    }

    public function sales(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $groupBy = $request->get('group_by', 'day');

        $format = match ($groupBy) {
            'week'  => '%x-W%v',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };

        $rows = DB::table('transactions')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(created_at, ?) as period, COUNT(*) as count, SUM(total) as total", [$format])
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        $summary = DB::table('transactions')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('COUNT(*) as count, SUM(total) as total')
            ->first();

        return response()->json([
            'summary' => $summary,
            'rows' => $rows,
        ]);
    }

    public function products(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $rows = DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.status', 'completed')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->selectRaw('transaction_items.product_id, transaction_items.product_name, SUM(transaction_items.quantity) as total_qty, SUM(transaction_items.subtotal) as total_revenue')
            ->groupBy('transaction_items.product_id', 'transaction_items.product_name')
            ->orderByDesc('total_qty')
            ->limit(50)
            ->get();

        return response()->json($rows);
    }

    public function employees(Request $request)
    {
        [$from, $to] = $this->dateRange($request);

        $rows = DB::table('transactions')
            ->join('users', 'users.id', '=', 'transactions.user_id')
            ->where('transactions.status', 'completed')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->selectRaw('users.id, users.name, users.employee_number, users.role, COUNT(transactions.id) as total_transactions, SUM(transactions.total) as total_sales')
            ->groupBy('users.id', 'users.name', 'users.employee_number', 'users.role')
            ->orderByDesc('total_sales')
            ->get();

        return response()->json($rows);
    }

    public function stock(Request $request)
    {
        $rows = Product::select('id', 'name', 'sku', 'category', 'stock', 'stock_min', 'is_active')
            ->withSum(['stockMovements as total_in' => fn($q) => $q->where('type', 'in')], 'quantity')
            ->withSum(['stockMovements as total_out' => fn($q) => $q->where('type', 'out')], 'quantity')
            ->orderBy('name')
            ->get();

        return response()->json($rows);
    }

    public function export(Request $request)
    {
        $request->validate([
            'type' => 'required|in:sales,products,employees,stock',
        ]);

        $type = $request->type;
        [$from, $to] = $this->dateRange($request);

        $data = match ($type) {
            'sales' => $this->getSalesData($from, $to, $request->get('group_by', 'day')),
            'products' => $this->getProductsData($from, $to),
            'employees' => $this->getEmployeesData($from, $to),
            'stock' => $this->getStockData(),
        };

        $filename = "laporan_{$type}_" . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new ReportExport($data['headers'], $data['rows']), $filename);
    }

    private function getSalesData(Carbon $from, Carbon $to, string $groupBy): array
    {
        $format = match ($groupBy) {
            'week'  => '%x-W%v',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };

        $rows = DB::table('transactions')
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(created_at, ?) as period, COUNT(*) as count, SUM(total) as total", [$format])
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(fn($r) => [$r->period, $r->count, number_format($r->total, 2, '.', '')]);

        return [
            'headers' => ['Periode', 'Jumlah Transaksi', 'Total Penjualan'],
            'rows' => $rows->toArray(),
        ];
    }

    private function getProductsData(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('transaction_items')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->where('transactions.status', 'completed')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->selectRaw('transaction_items.product_name, SUM(transaction_items.quantity) as total_qty, SUM(transaction_items.subtotal) as total_revenue')
            ->groupBy('transaction_items.product_name')
            ->orderByDesc('total_qty')
            ->get()
            ->map(fn($r) => [$r->product_name, $r->total_qty, number_format($r->total_revenue, 2, '.', '')]);

        return [
            'headers' => ['Nama Produk', 'Qty Terjual', 'Total Pendapatan'],
            'rows' => $rows->toArray(),
        ];
    }

    private function getEmployeesData(Carbon $from, Carbon $to): array
    {
        $rows = DB::table('transactions')
            ->join('users', 'users.id', '=', 'transactions.user_id')
            ->where('transactions.status', 'completed')
            ->whereBetween('transactions.created_at', [$from, $to])
            ->selectRaw('users.name, users.employee_number, users.role, COUNT(transactions.id) as total_transactions, SUM(transactions.total) as total_sales')
            ->groupBy('users.id', 'users.name', 'users.employee_number', 'users.role')
            ->orderByDesc('total_sales')
            ->get()
            ->map(fn($r) => [$r->name, $r->employee_number, $r->role, $r->total_transactions, number_format($r->total_sales, 2, '.', '')]);

        return [
            'headers' => ['Nama', 'No. Karyawan', 'Role', 'Total Transaksi', 'Total Penjualan'],
            'rows' => $rows->toArray(),
        ];
    }

    private function getStockData(): array
    {
        $rows = Product::select('name', 'sku', 'category', 'stock', 'stock_min', 'is_active')
            ->withSum(['stockMovements as total_in' => fn($q) => $q->where('type', 'in')], 'quantity')
            ->withSum(['stockMovements as total_out' => fn($q) => $q->where('type', 'out')], 'quantity')
            ->orderBy('name')
            ->get()
            ->map(fn($p) => [
                $p->name, $p->sku, $p->category,
                $p->stock, $p->stock_min,
                $p->total_in ?? 0, $p->total_out ?? 0,
                $p->is_active ? 'Aktif' : 'Nonaktif',
            ]);

        return [
            'headers' => ['Nama', 'SKU', 'Kategori', 'Stok', 'Stok Min', 'Total Masuk', 'Total Keluar', 'Status'],
            'rows' => $rows->toArray(),
        ];
    }
}
