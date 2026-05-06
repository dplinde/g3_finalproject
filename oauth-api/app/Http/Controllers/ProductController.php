<?php
// app/Http/Controllers/ProductController.php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    // PUBLIC: Browse products (no login needed)
    public function index(Request $request)
    {
        $query = Product::with(['seller', 'category'])->active();

        // Search
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Category filter
        if ($request->has('category')) {
            $query->whereHas('category', function($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Price filter
        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        // Sorting
        $sortBy = $request->get('sort', 'created_at');
        $sortOrder = $request->get('order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $products = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    // PUBLIC: View single product
    public function show(Product $product)
    {
        $product->increment('views');

        return response()->json([
            'success' => true,
            'data' => $product->load(['seller', 'category', 'reviews.user']),
        ]);
    }

    // SELLER ONLY: Create product
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'images' => 'nullable|array',
        ]);

        $product = $request->user()->products()->create([
            'name' => $request->name,
            'slug' => Str::slug($request->name) . '-' . uniqid(),
            'category_id' => $request->category_id,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'images' => $request->images ?? [],
            'status' => 'draft',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Product created. Publish it to make it visible.',
            'data' => $product,
        ], 201);
    }

    // SELLER ONLY: Update product
    public function update(Request $request, Product $product)
    {
        if ($product->seller_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'sometimes|string',
            'price' => 'sometimes|numeric|min:0',
            'stock' => 'sometimes|integer|min:0',
            'status' => 'sometimes|in:active,draft,out_of_stock',
        ]);

        $product->update($request->only(['name', 'price', 'stock', 'status', 'description']));

        return response()->json([
            'success' => true,
            'message' => 'Product updated',
            'data' => $product,
        ]);
    }

    // SELLER ONLY: Delete product
    public function destroy(Request $request, Product $product)
    {
        if ($product->seller_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted',
        ]);
    }

    // SELLER ONLY: My products
    public function myProducts(Request $request)
    {
        $products = $request->user()
            ->products()
            ->with('category')
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }
}
