<?php
// app/Http/Controllers/ReviewController.php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Product;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Create review
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        // Check if user purchased this product
        $hasPurchased = OrderItem::whereHas('order', function($q) use ($request) {
                $q->where('user_id', $request->user()->id)
                  ->where('status', 'completed');
            })
            ->where('product_id', $request->product_id)
            ->exists();

        if (!$hasPurchased) {
            return response()->json([
                'message' => 'You can only review products you have purchased'
            ], 403);
        }

        // Check if already reviewed
        $existing = Review::where('user_id', $request->user()->id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($existing) {
            return response()->json(['message' => 'You already reviewed this product'], 400);
        }

        $review = Review::create([
            'user_id' => $request->user()->id,
            'product_id' => $request->product_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'verified_purchase' => true,
        ]);

        // Update product rating
        $product = Product::find($request->product_id);
        $product->updateRating();

        return response()->json([
            'success' => true,
            'message' => 'Review submitted',
            'data' => $review,
        ], 201);
    }
}
