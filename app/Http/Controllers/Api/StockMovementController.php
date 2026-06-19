<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockMovementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = StockMovement::with(['product', 'user']);

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $paginated = $query->latest()->paginate(20);
        return response()->json([
            'success' => true,
            'data' => $paginated->items(),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'total' => $paginated->total(),
        ]);
    }

    public function stockIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $movement = DB::transaction(function () use ($validated) {
            $product = Product::findOrFail($validated['product_id']);
            $beforeStock = $product->stock;
            $product->increment('stock', $validated['qty']);

            return StockMovement::create([
                'product_id' => $product->id,
                'reference_type' => 'manual_adjustment',
                'type' => 'IN',
                'qty' => $validated['qty'],
                'before_stock' => $beforeStock,
                'after_stock' => $product->fresh()->stock,
                'notes' => $validated['notes'] ?? null,
                'user_id' => auth()->id(),
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => $movement->load(['product', 'user']),
        ], 201);
    }

    public function stockOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        $movement = DB::transaction(function () use ($validated) {
            $product = Product::findOrFail($validated['product_id']);

            if ($product->stock < $validated['qty']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock',
                ], 400);
            }

            $beforeStock = $product->stock;
            $product->decrement('stock', $validated['qty']);

            return StockMovement::create([
                'product_id' => $product->id,
                'reference_type' => 'manual_adjustment',
                'type' => 'OUT',
                'qty' => $validated['qty'],
                'before_stock' => $beforeStock,
                'after_stock' => $product->fresh()->stock,
                'notes' => $validated['notes'] ?? null,
                'user_id' => auth()->id(),
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => $movement->load(['product', 'user']),
        ], 201);
    }

    public function adjust(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'new_stock' => 'required|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $movement = DB::transaction(function () use ($validated) {
            $product = Product::findOrFail($validated['product_id']);
            $beforeStock = $product->stock;
            $qty = abs($validated['new_stock'] - $beforeStock);

            if ($validated['new_stock'] === $beforeStock) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock is already at this value',
                ], 400);
            }

            $type = $validated['new_stock'] > $beforeStock ? 'IN' : 'OUT';

            if ($type === 'OUT' && $product->stock < $qty) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock',
                ], 400);
            }

            $product->update(['stock' => $validated['new_stock']]);

            return StockMovement::create([
                'product_id' => $product->id,
                'reference_type' => 'manual_adjustment',
                'type' => 'ADJUSTMENT',
                'qty' => $qty,
                'before_stock' => $beforeStock,
                'after_stock' => $validated['new_stock'],
                'notes' => $validated['notes'] ?? null,
                'user_id' => auth()->id(),
            ]);
        });

        return response()->json([
            'success' => true,
            'data' => $movement->load(['product', 'user']),
        ], 201);
    }
}
