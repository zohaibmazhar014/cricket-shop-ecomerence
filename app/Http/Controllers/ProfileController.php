<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ProfileController extends Controller
{
    public function orders(Request $request): JsonResponse
    {
        return response()->json([
            'orders' => $request->user()
                ->orders()
                ->with('items')
                ->latest()
                ->get(),
        ]);
    }

    public function order(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return response()->json([
            'order' => $order->load('items'),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'current_password' => ['required_with:password', 'nullable', 'string'],
            'password' => ['nullable', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = $request->user();

        if (filled($data['password'] ?? null) && ! Hash::check($data['current_password'] ?? '', $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->name = $data['name'];

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $user->fresh(),
        ]);
    }
}
