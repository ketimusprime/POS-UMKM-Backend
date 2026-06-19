<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::apiResource('products', ProductController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('suppliers', SupplierController::class);

    Route::get('transactions', [TransactionController::class, 'index']);
    Route::get('transactions/{id}', [TransactionController::class, 'show']);
    Route::post('transactions/checkout', [TransactionController::class, 'checkout']);

    Route::get('stock-movements', [StockMovementController::class, 'index']);
    Route::post('stock-movements/stock-in', [StockMovementController::class, 'stockIn']);
    Route::post('stock-movements/stock-out', [StockMovementController::class, 'stockOut']);
    Route::post('stock-movements/adjust', [StockMovementController::class, 'adjust']);

    Route::get('reports/daily', [ReportController::class, 'daily']);
    Route::get('reports/monthly', [ReportController::class, 'monthly']);
    Route::get('reports/top-products', [ReportController::class, 'topProducts']);

    Route::get('dashboard/stats', [DashboardController::class, 'stats']);
    Route::get('dashboard/low-stock', [DashboardController::class, 'lowStock']);
});
