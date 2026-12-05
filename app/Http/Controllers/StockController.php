<?php
namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Product;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function stock()
    {
        // Load both product and supplier relationships
        $stocks = Stock::with(['product', 'supplier'])->get();
        return view('stock.index', compact('stocks'));
    }

    public function create()
    {
        // Fetch all products and suppliers
        $suppliers = Supplier::all();
        $products = Product::all();
        return view('stock.create', compact('products', 'suppliers'));
    }

    
    public function edit(Stock $stock)
    {
        $products = Product::all();
        $suppliers = Supplier::all();

        return view('stock.edit', compact('stock', 'products', 'suppliers'));
    }

    public function update(Request $request, Stock $stock)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'product_id' => 'required|exists:products,id',
            'cost' => 'required|numeric',
            'selling_price' => 'required|numeric',
            'quantity' => 'required|integer|min:1',
            'status' => 'required|boolean',
        ]);

        $stock->update($request->all());

        return redirect()->route('stock.index')->with('success', 'Stock updated successfully.');
    }

    public function destroy($id)
    {
        $stock = Stock::findOrFail($id);
        $stock->delete();

        return response()->json(['success' => 'Stock deleted successfully']);
    }
    public function store(Request $request)
{
    // Validate the incoming request
    $request->validate([
        'supplier_id' => 'required|exists:suppliers,id',
        'product_id' => 'required|exists:products,id',
        'cost' => 'required|numeric',
        'selling_price' => 'required|numeric',
        'quantity' => 'required|integer|min:1',
        'status' => 'required|boolean',
    ]);

    // Create the stock record
    Stock::create($request->all());

    // Redirect back to the stock index with a success message
    return redirect()->route('stock.stock')->with('success', 'Stock added successfully.');
}

}
