@extends('layouts.admin')

@section('title', 'Edit Stock')
@section('content-header', 'Edit Stock')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('stocks.update', $stock) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="product_id">Product</label>
                    <select name="product_id" class="form-control @error('product_id') is-invalid @enderror" id="product_id" required>
                        <option value="">Select product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ (string) old('product_id', $stock->product_id) === (string) $product->id ? 'selected' : '' }}>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-6">
                    <label for="supplier_id">Supplier</label>
                    <select name="supplier_id" class="form-control @error('supplier_id') is-invalid @enderror" id="supplier_id" required>
                        <option value="">Select supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ (string) old('supplier_id', $stock->supplier_id) === (string) $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->supplier_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="cost">Unit Cost</label>
                    <input type="number" step="0.01" min="0" name="cost" class="form-control @error('cost') is-invalid @enderror" id="cost" placeholder="0.00" value="{{ old('cost', $stock->cost) }}" required>
                    @error('cost')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-4">
                    <label for="selling_price">Selling Price</label>
                    <input type="number" step="0.01" min="0" name="selling_price" class="form-control @error('selling_price') is-invalid @enderror" id="selling_price" placeholder="0.00" value="{{ old('selling_price', $stock->selling_price) }}" required>
                    @error('selling_price')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-4">
                    <label for="quantity">Quantity</label>
                    <input type="number" min="0" step="1" name="quantity" class="form-control @error('quantity') is-invalid @enderror" id="quantity" placeholder="0" value="{{ old('quantity', $stock->quantity) }}" required>
                    @error('quantity')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" class="form-control @error('status') is-invalid @enderror" id="status">
                    <option value="1" {{ (string) old('status', (int) $stock->status) === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ (string) old('status', (int) $stock->status) === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="d-flex justify-content-end mt-4">
                <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary mr-2">Cancel</a>
                <button class="btn btn-primary" type="submit">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
