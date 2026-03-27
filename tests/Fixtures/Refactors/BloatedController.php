<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string',
        ]);

        // Check product availability
        $product = DB::table('products')->where('id', $validated['product_id'])->first();
        if ($product === null) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        // Check stock
        if ($product->stock < $validated['quantity']) {
            return response()->json(['error' => 'Insufficient stock'], 422);
        }

        // Create order
        $order = DB::table('orders')->insert([
            'product_id' => $validated['product_id'],
            'quantity' => $validated['quantity'],
            'total' => $product->price * $validated['quantity'],
            'notes' => $validated['notes'] ?? null,
        ]);

        // Update stock
        DB::table('products')
            ->where('id', $validated['product_id'])
            ->update(['stock' => $product->stock - $validated['quantity']]);

        // Send notification
        if ($validated['quantity'] > 10) {
            Mail::raw('Large order placed', function ($message) {
                $message->to('admin@example.com');
            });
        }

        return response()->json(['order' => $order]);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string',
        ]);

        $order = DB::table('orders')->where('id', $id)->first();
        if ($order === null) {
            return response()->json(['error' => 'Not found'], 404);
        }

        // Restore stock
        DB::table('products')
            ->where('id', $order->product_id)
            ->update(['stock' => DB::raw('stock + '.$order->quantity)]);

        // Update order status
        DB::table('orders')
            ->where('id', $id)
            ->update(['status' => 'cancelled', 'cancel_reason' => $validated['reason']]);

        // Notify customer
        Mail::raw('Your order has been cancelled', function ($message) {
            $message->to('customer@example.com');
        });

        return response()->json(['cancelled' => true]);
    }
}
