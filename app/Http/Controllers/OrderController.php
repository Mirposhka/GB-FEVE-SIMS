<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderStoreRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $query = Order::query();

        if (!empty($validated['start_date'])) {
            $query->where('created_at', '>=', $validated['start_date'] . ' 00:00:00');
        }
        if (!empty($validated['end_date'])) {
            $query->where('created_at', '<=', $validated['end_date'] . ' 23:59:59');
        }

        $orderIdsSubquery = (clone $query)->select('id');
        $orderCount = (clone $query)->count();
        $total = (float) OrderItem::whereIn('order_id', $orderIdsSubquery)->sum('selling_price');
        $receivedAmount = (float) Payment::whereIn('order_id', $orderIdsSubquery)->sum('amount');
        $unpaidAmount = max($total - $receivedAmount, 0);

        $orders = $query->with(['items', 'payments', 'customer'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', compact('orders', 'orderCount', 'total', 'receivedAmount', 'unpaidAmount'));
    }

    public function store(OrderStoreRequest $request)
    {
        $user = $request->user();

        $order = DB::transaction(function () use ($request, $user) {
            $cart = $user->cart()->get();

            if ($cart->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Your cart is empty. Add at least one item before checking out.'],
                ]);
            }

            $stocks = Stock::whereIn('id', $cart->pluck('id'))
                ->lockForUpdate()
                ->with('product')
                ->get()
                ->keyBy('id');

            foreach ($cart as $cartStock) {
                $stock = $stocks->get($cartStock->id);
                $qty = (int) $cartStock->pivot->quantity;

                if (!$stock || !$stock->status) {
                    throw ValidationException::withMessages([
                        'cart' => ['An item in your cart is no longer available.'],
                    ]);
                }

                if ($qty < 1 || $stock->quantity < $qty) {
                    $name = $stock->product ? $stock->product->name : 'Stock #' . $stock->id;
                    throw ValidationException::withMessages([
                        'cart' => ["Insufficient stock for {$name}. Available: {$stock->quantity}."],
                    ]);
                }
            }

            $order = Order::create([
                'customer_id' => $request->customer_id ?: null,
                'user_id' => $user->id,
            ]);

            foreach ($cart as $cartStock) {
                $stock = $stocks->get($cartStock->id);
                $qty = (int) $cartStock->pivot->quantity;
                $newQty = (int) $stock->quantity - $qty;

                $order->items()->create([
                    'selling_price' => round($stock->selling_price * $qty, 2),
                    'quantity' => $qty,
                    'stock_id' => $stock->id,
                ]);

                $stock->decrement('quantity', $qty);

                StockMovement::create([
                    'stock_id' => $stock->id,
                    'user_id' => $user->id,
                    'type' => 'out',
                    'quantity' => -$qty,
                    'quantity_after' => $newQty,
                    'unit_cost' => $stock->cost,
                    'note' => "Order #{$order->id}",
                ]);
            }

            $user->cart()->detach();

            $order->payments()->create([
                'amount' => $request->amount,
                'user_id' => $user->id,
            ]);

            return $order;
        });

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
        ], 201);
    }
}
