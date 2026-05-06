<?php
// app/Http/Controllers/OrderController.php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:api');
    }

    // Checkout
    public function checkout(Request $request)
    {
        $request->validate([
            'shipping_address' => 'required|string',
            'payment_method' => 'required|string',
        ]);

        $cart = $request->user()->cart()->with('product')->get();

        if ($cart->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        // Check stock
        foreach ($cart as $item) {
            if ($item->product->stock < $item->quantity) {
                return response()->json([
                    'message' => "Insufficient stock for {$item->product->name}"
                ], 400);
            }
        }

        // Calculate total
        $total = 0;
        foreach ($cart as $item) {
            $total += $item->quantity * $item->product->price;
        }

        // Create order
        $order = Order::create([
            'order_number' => 'ORD-' . strtoupper(Str::random(10)),
            'user_id' => $request->user()->id,
            'total_amount' => $total,
            'shipping_address' => $request->shipping_address,
            'payment_method' => $request->payment_method,
            'status' => 'pending',
        ]);

        // Create order items & update stock
        foreach ($cart as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'price' => $item->product->price,
            ]);

            // Reduce stock
            $item->product->decrement('stock', $item->quantity);
        }

        // Clear cart
        $request->user()->cart()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order placed successfully',
            'data' => $order->load('items.product'),
        ], 201);
    }

    // My orders
    public function myOrders(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->with('items.product')
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    // View single order
    public function show(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $order->load('items.product'),
        ]);
    }

    // Cancel order
    public function cancel(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Order cannot be cancelled'], 400);
        }

        // Restore stock
        foreach ($order->items as $item) {
            $item->product->increment('stock', $item->quantity);
        }

        $order->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Order cancelled',
        ]);
    }

    // Seller: Get orders for seller's products
    public function sellerOrders(Request $request)
    {
        $orders = OrderItem::whereHas('product', function($q) use ($request) {
                $q->where('seller_id', $request->user()->id);
            })
            ->with(['order', 'product'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    // Seller: Update order status
    public function updateStatus(Request $request, Order $order, $status)
    {
        $allowed = ['processing', 'completed', 'cancelled'];
        if (!in_array($status, $allowed)) {
            return response()->json(['message' => 'Invalid status'], 400);
        }

        $order->update(['status' => $status]);

        return response()->json([
            'success' => true,
            'message' => "Order status updated to {$status}",
        ]);
    }
}
