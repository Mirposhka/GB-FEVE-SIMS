<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $products = new Product();

        if ($request->search) {
            $products = $products->where('name', 'LIKE', "%{$request->search}%");
        }

        $products = $products->latest()->paginate(10);

        if ($request->wantsJson()) {
            return ProductResource::collection($products);
        }

        return view('products.index', compact('products'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $categories = Category::all();
        return view('products.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  ProductStoreRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
{
    $request->validate([
        'categ_id' => 'required|exists:categories,id',
        'name' => 'required|string',
        'description' => 'nullable|string',
        'barcode' => 'required|unique:products',
        'status' => 'required|boolean',
    ]);

    $image_path = '';
    if ($request->hasFile('image')) {
        $image_path = $request->file('image')->store('products', 'public');
    }

    $product = Product::create([
        'name' => $request->name,
        'description' => $request->description,
        'image' => $image_path,
        'barcode' => $request->barcode,
        'categ_id' => $request->categ_id,
        'status' => $request->status,
    ]);

    return redirect()->route('products.index')->with('success', 'Product created successfully.');
}

    /**
     * Show the form for editing the specified resource.
     *
     * @param  Product  $product
     * @return \Illuminate\Http\Response
     */
    public function edit(Product $product)
    {
        $categories = Category::all();
        return view('products.edit', compact('product', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  ProductUpdateRequest  $request
     * @param  Product  $product
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Product $product)
    {
        $product->name = $request->name;
        $product->description = $request->description;
        $product->barcode = $request->barcode;
        $product->status = $request->status;
        $product->categ_id = $request->categ_id;

        if ($request->hasFile('image')) {
            // Delete old image if it exists
            if ($product->image) {
                Storage::delete($product->image);
            }

            // Store new image
            $image_path = $request->file('image')->store('products', 'public');
            $product->image = $image_path;
        }

        if (!$product->save()) {
            return redirect()->back()->with('error', 'Sorry, something went wrong while updating the product.');
        }

        return redirect()->route('products.index')->with('success', 'Success! Product has been updated.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  Product  $product
     * @return \Illuminate\Http\Response
     */
    public function destroy(Product $product)
    {
        if ($product->image) {
            Storage::delete($product->image);
        }

        $product->delete();

        return response()->json(['success' => true]);
    }
}
