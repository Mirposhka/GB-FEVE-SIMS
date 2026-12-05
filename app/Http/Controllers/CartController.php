<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return response()->json(
                $request->user()->cart()->with('product')->get()
            );
        }

        return view('cart.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'stock_id' => 'required|integer|exists:stocks,id',
        ]);

        $stock = Stock::find($validated['stock_id']);

        if (!$stock || !$stock->status) {
            return response()->json([
                'message' => 'This stock item is unavailable.',
            ], 400);
        }

        $cart = $request->user()->cart()->where('stocks.id', $stock->id)->first();

        if ($cart) {
            if ($stock->quantity <= $cart->pivot->quantity) {
                return response()->json([
                    'message' => 'Only ' . $stock->quantity . ' unit(s) available in stock.',
                ], 400);
            }

            $cart->pivot->quantity += 1;
            $cart->pivot->save();
        } else {
            if ($stock->quantity < 1) {
                return response()->json([
                    'message' => 'Item is out of stock.',
                ], 400);
            }

            $request->user()->cart()->attach($stock->id, ['quantity' => 1]);
        }

        return response('', 204);
    }

    public function changeQty(Request $request)
    {
        $validated = $request->validate([
            'stock_id' => 'required|integer|exists:stocks,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = $request->user()->cart()->where('stocks.id', $validated['stock_id'])->first();

        if (!$cart) {
            return response()->json([
                'message' => 'Item not found in cart.',
            ], 404);
        }

        $stock = Stock::find($validated['stock_id']);
        if (!$stock || !$stock->status || $validated['quantity'] > $stock->quantity) {
            return response()->json([
                'message' => 'Only ' . ($stock ? $stock->quantity : 0) . ' unit(s) available in stock.',
            ], 400);
        }

        $cart->pivot->quantity = $validated['quantity'];
        $cart->pivot->save();

        return response()->json(['success' => true]);
    }

    public function delete(Request $request)
    {
        $validated = $request->validate([
            'stock_id' => 'required|integer|exists:stocks,id',
        ]);

        $request->user()->cart()->detach($validated['stock_id']);

        return response('', 204);
    }

    public function empty(Request $request)
    {
        $request->user()->cart()->detach();

        return response('', 204);
    }
}
