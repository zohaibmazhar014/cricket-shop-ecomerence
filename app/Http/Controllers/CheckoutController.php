<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fullname' => ['required', 'string', 'max:255'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'zip' => ['required', 'string', 'max:50'],
            'country' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:50'],
            'shipping_method' => ['required', 'integer', Rule::exists('shipping_methods', 'id')->where('status', 'active')],
            'payment_method' => ['required', Rule::in(['bank_deposit', 'cod'])],
            'bank_deposit_name' => ['required_if:payment_method,bank_deposit', 'nullable', 'string', 'max:255'],
            'transaction_screenshot' => ['required_if:payment_method,bank_deposit', 'nullable', 'image', 'max:4096'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.colour' => ['nullable', 'string', 'max:255'],
            'items.*.size' => ['nullable', 'string', 'max:255'],
            'items.*.weight' => ['nullable', 'string', 'max:255'],
        ]);

        $shippingMethod = ShippingMethod::query()->where('status', 'active')->findOrFail($data['shipping_method']);
        $shippingTotal = (float) $shippingMethod->charge;

        $order = DB::transaction(function () use ($request, $data, $shippingMethod, $shippingTotal) {
            $subtotal = 0;
            $items = collect($data['items'])->map(function (array $item) use (&$subtotal) {
                $product = Product::query()
                    ->with(['colourStocks.colour', 'sizeStocks.size', 'weightStocks.weight'])
                    ->whereIn('status', ['active', 'out_of_stock'])
                    ->findOrFail($item['product_id']);

                abort_if($product->status === 'out_of_stock' || $product->quantity < $item['quantity'], 422, "{$product->title} is not available in this quantity.");
                abort_if($product->has_colours && blank($item['colour'] ?? null), 422, "Please select a colour for {$product->title}.");
                abort_if($product->has_sizes && blank($item['size'] ?? null), 422, "Please select a size for {$product->title}.");
                abort_if($product->has_weights && blank($item['weight'] ?? null), 422, "Please select a weight for {$product->title}.");

                if ($product->has_colours) {
                    $colourStock = $product->colourStocks->first(fn ($stock) => $stock->colour?->name === ($item['colour'] ?? null));
                    abort_if(! $colourStock || $colourStock->quantity < $item['quantity'], 422, "{$product->title} is not available in this colour quantity.");
                }

                if ($product->has_sizes) {
                    $sizeStock = $product->sizeStocks->first(fn ($stock) => $stock->size?->name === ($item['size'] ?? null));
                    abort_if(! $sizeStock || $sizeStock->quantity < $item['quantity'], 422, "{$product->title} is not available in this size quantity.");
                }

                if ($product->has_weights) {
                    $weightStock = $product->weightStocks->first(fn ($stock) => $stock->weight?->name === ($item['weight'] ?? null));
                    abort_if(! $weightStock || $weightStock->quantity < $item['quantity'], 422, "{$product->title} is not available in this weight quantity.");
                }

                $lineTotal = (float) $product->price * (int) $item['quantity'];
                $subtotal += $lineTotal;

                return [
                    'product' => $product,
                    'quantity' => (int) $item['quantity'],
                    'colour' => $item['colour'] ?? null,
                    'size' => $item['size'] ?? null,
                    'weight' => $item['weight'] ?? null,
                    'unit_price' => $product->price,
                    'total' => $lineTotal,
                ];
            });

            $screenshotPath = null;
            $screenshotUrl = null;

            if ($request->hasFile('transaction_screenshot')) {
                $screenshotPath = $request->file('transaction_screenshot')->store('transactions', 'public');
                $screenshotUrl = Storage::disk('public')->url($screenshotPath);
            }

            $order = Order::query()->create([
                'user_id' => $request->user()->id,
                'order_number' => 'ORD-'.now()->format('YmdHis').'-'.random_int(1000, 9999),
                'fullname' => $data['fullname'],
                'address_line_1' => $data['address_line_1'],
                'address_line_2' => $data['address_line_2'] ?? null,
                'city' => $data['city'],
                'state' => $data['state'],
                'zip' => $data['zip'],
                'country' => $data['country'],
                'phone_number' => $data['phone_number'],
                'shipping_method' => $shippingMethod->name,
                'payment_method' => $data['payment_method'],
                'bank_deposit_name' => $data['bank_deposit_name'] ?? null,
                'transaction_screenshot_path' => $screenshotPath,
                'transaction_screenshot_url' => $screenshotUrl,
                'subtotal' => $subtotal,
                'shipping_total' => $shippingTotal,
                'total' => $subtotal + $shippingTotal,
                'status' => 'pending',
            ]);

            $items->each(function (array $item) use ($order) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_title' => $item['product']->title,
                    'sku' => $item['product']->sku,
                    'colour' => $item['colour'],
                    'size' => $item['size'],
                    'weight' => $item['weight'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $item['total'],
                ]);

                $item['product']->decrement('quantity', $item['quantity']);

                if ($item['colour']) {
                    $item['product']->colourStocks->first(fn ($stock) => $stock->colour?->name === $item['colour'])?->decrement('quantity', $item['quantity']);
                }

                if ($item['size']) {
                    $item['product']->sizeStocks->first(fn ($stock) => $stock->size?->name === $item['size'])?->decrement('quantity', $item['quantity']);
                }

                if ($item['weight']) {
                    $item['product']->weightStocks->first(fn ($stock) => $stock->weight?->name === $item['weight'])?->decrement('quantity', $item['quantity']);
                }
            });

            return $order->load('items');
        });

        return response()->json([
            'message' => 'Your order has been placed successfully.',
            'order' => $order,
        ], 201);
    }
}
