<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            $request->user()->orders()->with('items.product')->latest('placed_at')->paginate(15)
        );
    }

    public function store(StoreOrderRequest $request)
    {
        $user = $request->user();

        $order = DB::transaction(function () use ($request, $user) {
            $total = 0;
            $itemRows = [];

            foreach ($request->items as $item) {
                // Lock the product row for the duration of this transaction so a
                // concurrent order on the same product can't read stale stock.
                $product = Product::where('id', $item['product_id'])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                abort_if(! $product, 422, "Product {$item['product_id']} is unavailable.");

                abort_if(
                    $product->stock_quantity < $item['quantity'],
                    422,
                    "Insufficient stock for {$product->name}. Available: {$product->stock_quantity}."
                );

                $unitPrice = $product->price ?? 0;
                $subtotal = $unitPrice * $item['quantity'];
                $total += $subtotal;

                $itemRows[] = [
                    'product_id' => $product->id,
                    'quantity'   => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal'   => $subtotal,
                ];

                $product->decrement('stock_quantity', $item['quantity']);
            }

            $order = $user->orders()->create([
                'status'           => 'pending',
                'total_amount'     => $total,
                'shipping_address' => $request->shipping_address,
                'contact_phone'    => $request->contact_phone ?? $user->phone,
                'payment_method'   => $request->payment_method,
                'payment_status'   => 'unpaid',
                'placed_at'        => now(),
            ]);

            $order->items()->createMany($itemRows);

            return $order;
        });

        return response()->json($order->load('items.product'), 201);
    }

    public function show(Order $order)
    {
        abort_if($order->user_id !== request()->user()->id, 403, 'Unauthorized.');

        return response()->json($order->load('items.product'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => ['required', 'in:pending,confirmed,shipped,delivered,cancelled'],
        ]);

        DB::transaction(function () use ($request, $order) {
            if ($request->status === 'cancelled' && $order->status !== 'cancelled') {
                foreach ($order->items as $item) {
                    Product::where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
                }
            }

            $order->update(['status' => $request->status]);
        });

        return response()->json($order->fresh());
    }
}
