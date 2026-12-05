<?php
namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        // Paginate the suppliers (default is 15 per page)
        $suppliers = Supplier::paginate(10); // Adjust the number as needed
        return view('supplier.index', compact('suppliers')); // Pass paginated suppliers to the view
    }

    public function create()
    {
        return view('supplier.create'); 
    }
    
    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->delete();

        return response()->json(['success' => 'Supplier deleted successfully']);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'supplier_name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'contact' => 'required|string|max:255',
            'status' => 'required|boolean',
        ]);
    
        Supplier::create($validatedData);
    
        return redirect()->route('supplier.index')->with('success', 'Supplier added successfully.');
    }

    public function edit(Supplier $supplier)
    {
        return view('supplier.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validatedData = $request->validate([
            'supplier_name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'contact' => 'required|string|max:255',
            'status' => 'required|boolean',
        ]);

        $supplier->update($validatedData);

        return redirect()->route('supplier.index')->with('success', 'Supplier updated successfully.');
    }

}
