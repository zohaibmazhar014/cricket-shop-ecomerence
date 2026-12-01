<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const STATUSES = [
        'pending',
        'confirmed',
        'processing',
        'shipped',
        'out_for_delivery',
        'delivered',
        'cancelled',
        'returned',
    ];

    public function index(): JsonResponse
    {
        return response()->json([
            'orders' => Order::query()
                ->with(['user:id,name,email', 'items'])
                ->latest()
                ->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json([
            'order' => $order->load(['user:id,name,email', 'items.product:id,title,sku']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $order->update(['status' => $data['status']]);

        return response()->json([
            'message' => 'Order status updated successfully.',
            'order' => $order->fresh()->load(['user:id,name,email', 'items']),
        ]);
    }
}
