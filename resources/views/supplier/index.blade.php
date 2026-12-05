@extends('layouts.admin')

@section('title', 'Suppliers')
@section('content-header', 'Suppliers')

@section('content-actions')
    <a href="{{ route('supplier.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus mr-1"></i> Add Supplier
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-clean">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Supplier</th>
                        <th>Address</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="num">#{{ $supplier->id }}</td>
                            <td class="font-weight-medium">{{ $supplier->supplier_name }}</td>
                            <td>{{ $supplier->address }}</td>
                            <td>{{ $supplier->contact }}</td>
                            <td>
                                <span class="badge badge-{{ $supplier->status ? 'success' : 'secondary' }}">
                                    {{ $supplier->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-muted small num">{{ $supplier->created_at->format('Y-m-d') }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('supplier.edit', $supplier) }}" class="btn btn-outline-secondary btn-sm"
                                   aria-label="Edit {{ $supplier->supplier_name }}" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                    data-url="{{ route('supplier.destroy', $supplier) }}"
                                    data-label="{{ $supplier->supplier_name }}"
                                    aria-label="Delete {{ $supplier->supplier_name }}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                No suppliers yet. <a href="{{ route('supplier.create') }}">Add a supplier</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($suppliers->hasPages())
        <div class="card-footer bg-white">
            {{ $suppliers->links() }}
        </div>
    @endif
</div>
@endsection
