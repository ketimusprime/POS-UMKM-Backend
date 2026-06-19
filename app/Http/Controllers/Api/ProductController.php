<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $paginated = $query->paginate(20);
        return response()->json([
            'success' => true,
            'data' => $paginated->items(),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'total' => $paginated->total(),
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $product->load('category'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'barcode' => 'nullable|string|max:50|unique:products',
            'sku' => 'nullable|string|max:50|unique:products',
            'name' => 'required|string|max:200',
            'purchase_price' => 'required|numeric',
            'selling_price' => 'required|numeric',
            'stock' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive,archived',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $this->uploadImage($request->file('image'));
        }

        $product = DB::transaction(function () use ($validated) {
            $product = Product::create($validated);

            if ($product->stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'reference_type' => 'initial_stock',
                    'type' => 'IN',
                    'qty' => $product->stock,
                    'before_stock' => 0,
                    'after_stock' => $product->stock,
                    'user_id' => auth()->id(),
                ]);
            }

            return $product;
        });

        return response()->json([
            'success' => true,
            'data' => $product->load('category'),
        ], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'barcode' => 'nullable|string|max:50|unique:products,barcode,' . $product->id,
            'sku' => 'nullable|string|max:50|unique:products,sku,' . $product->id,
            'name' => 'required|string|max:200',
            'purchase_price' => 'required|numeric',
            'selling_price' => 'required|numeric',
            'stock' => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive,archived',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $this->deleteImage($product->image);
            $validated['image'] = $this->uploadImage($request->file('image'));
        } elseif ($request->input('remove_image') === '1') {
            $this->deleteImage($product->image);
            $validated['image'] = null;
        }

        $product->update($validated);

        return response()->json([
            'success' => true,
            'data' => $product->load('category'),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->deleteImage($product->image);
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ]);
    }

    private function uploadImage($file): string
    {
        $filename = 'product_' . time() . '_' . uniqid() . '.' . $file->extension();
        $file->storeAs('products', $filename);
        return $filename;
    }

    private function deleteImage(?string $filename): void
    {
        if ($filename) {
            $path = storage_path('app/public/products/' . $filename);
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
