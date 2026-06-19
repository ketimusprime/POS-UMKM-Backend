<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $today = Carbon::today();

        $revenueToday = Transaction::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->sum('grand_total');

        $salesCount = Transaction::whereDate('created_at', $today)
            ->where('status', 'completed')
            ->count();

        $lowStockCount = Product::whereColumn('stock', '<=', 'minimum_stock')
            ->where('status', 'active')
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'revenue_today' => (float) $revenueToday,
                'total_sales' => $salesCount,
                'low_stock_count' => $lowStockCount,
            ],
        ]);
    }

    public function lowStock(): JsonResponse
    {
        $products = Product::with('category')
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->where('status', 'active')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }
}
