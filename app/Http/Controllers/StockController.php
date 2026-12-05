<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $query = Stock::with('product')
                ->where('status', true)
                ->whereHas('product', function ($q) use ($request) {
                    $q->where('status', true);
                    if ($request->filled('search')) {
                        $term = $request->search;
                        $q->where(function ($sub) use ($term) {
                            $sub->where('name', 'LIKE', "%{$term}%")
                                ->orWhere('barcode', 'LIKE', "%{$term}%");
                        });
                    }
                });

            return response()->json([
                'data' => $query->latest()->get(),
            ]);
        }

        $query = Stock::with(['product', 'supplier']);

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->whereHas('product', function ($p) use ($term) {
                    $p->where('name', 'LIKE', "%{$term}%")
                        ->orWhere('barcode', 'LIKE', "%{$term}%");
                })->orWhereHas('supplier', function ($s) use ($term) {
                    $s->where('supplier_name', 'LIKE', "%{$term}%");
                });
            });
        }

        $warningQty = max((int) config('settings.warning_quantity', 10), 0);

        if ($request->input('filter') === 'low') {
            $query->where('quantity', '<=', $warningQty);
        }

        $summary = DB::table('stocks')
            ->where('status', true)
            ->selectRaw('
                COUNT(*) AS active_skus,
                COALESCE(SUM(quantity), 0) AS total_units,
                COALESCE(SUM(quantity * cost), 0) AS cost_value,
                COALESCE(SUM(quantity * selling_price), 0) AS retail_value,
                COALESCE(SUM(CASE WHEN quantity <= ? THEN 1 ELSE 0 END), 0) AS low_count
            ', [$warningQty])
            ->first();

        $stocks = $query->latest()->paginate(10)->withQueryString();

        return view('stock.index', [
            'stocks' => $stocks,
            'summary' => $summary,
        ]);
    }

    public function stock(Request $request)
    {
        return $this->index($request);
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $products = Product::orderBy('name')->get();

        return view('stock.create', compact('products', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'product_id' => 'required|exists:products,id',
            'cost' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
            'status' => 'required|boolean',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $stock = Stock::create($validated);

            StockMovement::create([
                'stock_id' => $stock->id,
                'user_id' => $request->user()->id,
                'type' => 'in',
                'quantity' => (int) $stock->quantity,
                'quantity_after' => (int) $stock->quantity,
                'unit_cost' => $stock->cost,
                'note' => 'Initial stock',
            ]);
        });

        return redirect()->route('stocks.index')->with('success', 'Stock added successfully.');
    }

    public function edit(Stock $stock)
    {
        $products = Product::orderBy('name')->get();
        $suppliers = Supplier::orderBy('supplier_name')->get();

        return view('stock.edit', compact('stock', 'products', 'suppliers'));
    }

    public function update(Request $request, Stock $stock)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'product_id' => 'required|exists:products,id',
            'cost' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'status' => 'required|boolean',
        ]);

        DB::transaction(function () use ($validated, $request, $stock) {
            $locked = Stock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $oldQty = (int) $locked->quantity;
            $locked->update($validated);
            $newQty = (int) $locked->quantity;

            if ($newQty !== $oldQty) {
                StockMovement::create([
                    'stock_id' => $locked->id,
                    'user_id' => $request->user()->id,
                    'type' => 'adjustment',
                    'quantity' => $newQty - $oldQty,
                    'quantity_after' => $newQty,
                    'unit_cost' => $locked->cost,
                    'note' => 'Manual stock adjustment',
                ]);
            }
        });

        return redirect()->route('stocks.index')->with('success', 'Stock updated successfully.');
    }

    public function restock(Request $request, Stock $stock)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($validated, $request, $stock) {
            $locked = Stock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $addedQty = (int) $validated['quantity'];
            $newQty = (int) $locked->quantity + $addedQty;
            $unitCost = array_key_exists('unit_cost', $validated) && $validated['unit_cost'] !== null && $validated['unit_cost'] !== ''
                ? $validated['unit_cost']
                : $locked->cost;

            $locked->quantity = $newQty;
            $locked->cost = $unitCost;
            $locked->save();

            StockMovement::create([
                'stock_id' => $locked->id,
                'user_id' => $request->user()->id,
                'type' => 'in',
                'quantity' => $addedQty,
                'quantity_after' => $newQty,
                'unit_cost' => $unitCost,
                'note' => $validated['note'] ?: 'Stock-in restock',
            ]);
        });

        return redirect()->route('stocks.index')
            ->with('success', "Added {$validated['quantity']} unit(s) to stock.");
    }

    public function movements(Request $request)
    {
        $validated = $request->validate([
            'type' => 'nullable|in:in,out,adjustment',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'stock_id' => 'nullable|integer|exists:stocks,id',
        ]);

        $query = StockMovement::with(['stock.product', 'stock.supplier', 'user']);

        if (!empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }
        if (!empty($validated['stock_id'])) {
            $query->where('stock_id', $validated['stock_id']);
        }
        if (!empty($validated['start_date'])) {
            $query->where('created_at', '>=', $validated['start_date'] . ' 00:00:00');
        }
        if (!empty($validated['end_date'])) {
            $query->where('created_at', '<=', $validated['end_date'] . ' 23:59:59');
        }

        $summary = (clone $query)
            ->reorder()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END), 0) AS units_in,
                COALESCE(SUM(CASE WHEN quantity < 0 THEN ABS(quantity) ELSE 0 END), 0) AS units_out,
                COALESCE(SUM(CASE WHEN type = 'in' THEN quantity * COALESCE(unit_cost, 0) ELSE 0 END), 0) AS stock_in_cost
            ")
            ->first();

        $movements = $query->latest()->paginate(15)->withQueryString();

        return view('stock.movements', [
            'movements' => $movements,
            'unitsIn' => (int) ($summary->units_in ?? 0),
            'unitsOut' => (int) ($summary->units_out ?? 0),
            'stockInCost' => (float) ($summary->stock_in_cost ?? 0),
        ]);
    }

    public function destroy(Stock $stock)
    {
        if ($stock->orderItems()->exists()) {
            return response()->json([
                'message' => 'Cannot delete stock linked to existing orders. Set its status to Inactive instead.',
            ], 409);
        }

        $stock->delete();

        return response()->json(['success' => true]);
    }
}
