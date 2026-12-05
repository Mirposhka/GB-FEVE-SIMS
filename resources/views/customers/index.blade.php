@extends('layouts.admin')

@section('title', 'Customers')
@section('content-header', 'Customers')

@section('content-actions')
    <a href="{{ route('customers.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus mr-1"></i> Add Customer
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h2 class="h6 font-weight-bold mb-0">Customer Directory</h2>
        <span class="small text-muted num">{{ number_format($customers->total()) }} total</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-clean">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th class="text-right">Orders</th>
                        <th>Created</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        @php
                            $fullName = trim($customer->first_name . ' ' . $customer->last_name);
                            $initials = strtoupper(substr($customer->first_name, 0, 1) . substr($customer->last_name, 0, 1));
                        @endphp
                        <tr>
                            <td class="num text-muted">#{{ $customer->id }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    @if ($customer->getAvatarUrl())
                                        <img class="thumb-img mr-2" src="{{ $customer->getAvatarUrl() }}" alt="{{ $fullName }}">
                                    @else
                                        <span class="thumb-placeholder mr-2" aria-hidden="true">{{ $initials }}</span>
                                    @endif
                                    <span class="font-weight-medium">{{ $fullName }}</span>
                                </div>
                            </td>
                            <td>{{ $customer->email ?: '—' }}</td>
                            <td class="num">{{ $customer->phone ?: '—' }}</td>
                            <td class="text-muted">{{ $customer->address ?: '—' }}</td>
                            <td class="text-right">
                                <span class="badge {{ $customer->orders_count > 0 ? 'badge-soft-info' : 'badge-soft-secondary' }} num">
                                    {{ number_format($customer->orders_count) }}
                                </span>
                            </td>
                            <td class="text-muted small num">{{ $customer->created_at->format('M j, Y') }}</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-outline-secondary btn-sm"
                                   aria-label="Edit {{ $fullName }}" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                    data-url="{{ route('customers.destroy', $customer) }}"
                                    data-label="{{ $fullName }}"
                                    aria-label="Delete {{ $fullName }}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                No customers yet. <a href="{{ route('customers.create') }}">Add your first customer</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($customers->hasPages())
        <div class="card-footer bg-white">
            {{ $customers->links() }}
        </div>
    @endif
</div>
@endsection
