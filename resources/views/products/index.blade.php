@extends('layouts.admin')

@section('title', 'Products')
@section('content-header', 'Products')
@section('content-actions')
    <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus mr-1"></i> Add Product
    </a>
@endsection

@section('content')
@php $warningQty = (int) config('settings.warning_quantity', 10); @endphp

<div class="card">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
        <form action="{{ route('products.index') }}" method="GET" class="form-row align-items-center flex-grow-1">
            <div class="col-sm-6 col-md-4 mb-2 mb-sm-0">
                <label for="product-search" class="sr-only">Search products</label>
                <input type="text" id="product-search" name="search" class="form-control form-control-sm"
                    placeholder="Search by name or barcode..." value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-search mr-1"></i> Search
                </button>
                @if (request('search'))
                    <a href="{{ route('products.index') }}" class="btn btn-link btn-sm text-muted">Reset</a>
                @endif
            </div>
        </form>
        <span class="small text-muted num mt-2 mt-sm-0">{{ number_format($products->total()) }} total</span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-clean">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Barcode</th>
                        <th>Category</th>
                        <th class="text-right">In Stock</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php $inStock = (int) ($product->stocks_sum_quantity ?? 0); @endphp
                        <tr>
                            <td class="num text-muted">#{{ $product->id }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    @if ($product->image_url)
                                        <img class="thumb-img mr-2" src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                    @else
                                        <span class="thumb-placeholder mr-2" aria-hidden="true">
                                            <i class="fas fa-box"></i>
                                        </span>
                                    @endif
                                    <span class="font-weight-medium">{{ $product->name }}</span>
                                </div>
                            </td>
                            <td class="num text-muted">{{ $product->barcode }}</td>
                            <td>{{ $product->category->categ_name ?? 'Uncategorized' }}</td>
                            <td class="text-right">
                                <span class="badge num {{ $inStock <= 0 ? 'badge-soft-danger' : ($warningQty > 0 && $inStock <= $warningQty ? 'badge-soft-warning' : 'badge-soft-secondary') }}">
                                    {{ number_format($inStock) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $product->status ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                    {{ $product->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-muted small num">{{ $product->updated_at->format('M j, Y') }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('products.edit', $product) }}" class="btn btn-outline-secondary btn-sm"
                                   aria-label="Edit {{ $product->name }}" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                    data-url="{{ route('products.destroy', $product) }}"
                                    data-label="{{ $product->name }}"
                                    aria-label="Delete {{ $product->name }}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                @if (request('search'))
                                    No products matching "{{ request('search') }}".
                                @else
                                    No products yet. <a href="{{ route('products.create') }}">Add your first product</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($products->hasPages())
        <div class="card-footer bg-white">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
