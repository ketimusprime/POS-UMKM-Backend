<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function daily(Request $request): JsonResponse
    {
        $date = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();

        $transactions = Transaction::whereDate('created_at', $date)
            ->where('status', 'completed');

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date->format('Y-m-d'),
                'total_sales' => (float) $transactions->sum('grand_total'),
                'total_transactions' => $transactions->count(),
                'total_items_sold' => (int) TransactionItem::whereIn('transaction_id', $transactions->pluck('id'))->sum('qty'),
            ],
        ]);
    }

    public function monthly(Request $request): JsonResponse
    {
        $year = $request->filled('year') ? $request->year : Carbon::now()->year;

        $monthlyData = Transaction::whereYear('created_at', $year)
            ->where('status', 'completed')
            ->selectRaw('strftime("%m", created_at) as month')
            ->selectRaw('SUM(grand_total) as total_sales')
            ->selectRaw('COUNT(*) as total_transactions')
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => (int) $item->month,
                    'total_sales' => (float) $item->total_sales,
                    'total_transactions' => (int) $item->total_transactions,
                ];
            });

        $result = [];
        for ($i = 1; $i <= 12; $i++) {
            $found = $monthlyData->firstWhere('month', $i);
            $result[] = $found ?: ['month' => $i, 'total_sales' => 0, 'total_transactions' => 0];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'year' => (int) $year,
                'data' => $result,
            ],
        ]);
    }

    public function topProducts(Request $request): JsonResponse
    {
        $limit = $request->filled('limit') ? min((int) $request->limit, 50) : 10;

        $topProducts = TransactionItem::selectRaw('product_id, SUM(qty) as total_qty, SUM(subtotal) as total_revenue')
            ->whereHas('transaction', function ($q) {
                $q->where('status', 'completed');
            })
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit($limit)
            ->with('product')
            ->get()
            ->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'total_qty' => (int) $item->total_qty,
                    'total_revenue' => (float) $item->total_revenue,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $topProducts,
        ]);
    }
}
