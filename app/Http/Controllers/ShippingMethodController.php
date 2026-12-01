<?php

namespace App\Http\Controllers;

use App\Models\ShippingMethod;
use Illuminate\Http\JsonResponse;

class ShippingMethodController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'shipping_methods' => ShippingMethod::query()
                ->where('status', 'active')
                ->orderBy('charge')
                ->get(['id', 'name', 'slug', 'description', 'charge']),
        ]);
    }
}
