<?php
namespace App\Http\Controllers;

use App\Models\Stock;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            // Return the user's cart, now with stock data
            return response(
                $request->user()->cart()->with(['stock'])->get()
            );
        }
        return view('cart.index');
    }

    public function store(Request $request)
    {
        $stocks = Stock::all();
        $validated = $request->validate([
            'stock_id' => 'required|exists:stocks,id',
        ]);

        $stock_id = $validated['stock_id'];
        $stock = Stock::find($stock_id);

        if (!$stock) {
            return response([
                'message' => 'Stock not found.',
            ], 404);
        }

        $cart = $request->user()->cart()->where('stock_id', $stock_id)->first();

        if ($cart) {
            if ($stock->quantity <= $cart->pivot->quantity) {
                return response([
                    'message' => 'Stock available only: ' . $stock->quantity,
                ], 400);
            }
            $cart->pivot->quantity += 1;
            $cart->pivot->save();
        } else {
            if ($stock->quantity < 1) {
                return response([
                    'message' => 'Stock out of stock.',
                ], 400);
            }
            $request->user()->cart()->attach($stock_id, ['quantity' => 1]);
        }

        return response('', 204);
    }

    public function changeQty(Request $request)
    {
        $validated = $request->validate([
            'stock_id' => 'required|exists:stocks,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = $request->user()->cart()->where('stock_id', $validated['stock_id'])->first();

        if (!$cart) {
            return response([
                'message' => 'Item not found in cart.',
            ], 404);
        }

        $stock = Stock::find($validated['stock_id']);
        if ($validated['quantity'] > $stock->quantity) {
            return response([
                'message' => 'Quantity exceeds available stock.',
            ], 400);
        }

        $cart->pivot->quantity = $validated['quantity'];
        $cart->pivot->save();

        return response(['success' => true]);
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