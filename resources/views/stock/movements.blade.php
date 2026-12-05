@extends('layouts.admin')

@section('title', 'Stock-In Log')
@section('content-header', 'Stock-In & Movement Log')

@section('content-actions')
    <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-box mr-1"></i> Back to Inventory
    </a>
@endsection

@section('content')
@php $currency = config('settings.currency_symbol', '₱'); @endphp

<div class="row mb-3">
    <div class="col-sm-4 mb-2 mb-sm-0">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Units In</div>
                    <div class="metric-value text-success">+{{ number_format($unitsIn) }}</div>
                </div>
                <div class="metric-icon metric-icon-success"><i class="fas fa-arrow-down"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-4 mb-2 mb-sm-0">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Stock-In Value</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($stockInCost, 2) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-coins"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Units Out</div>
                    <div class="metric-value">-{{ number_format($unitsOut) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-arrow-up"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <form action="{{ route('stocks.movements') }}" method="GET" class="form-row align-items-end">
            @if (request('stock_id'))
                <input type="hidden" name="stock_id" value="{{ request('stock_id') }}">
            @endif
            <div class="form-group col-sm-3 col-md-2 mb-2 mb-sm-0">
                <label for="type" class="small text-muted mb-1">Type</label>
                <select id="type" name="type" class="form-control form-control-sm">
                    <option value="">All movements</option>
                    <option value="in" {{ request('type') === 'in' ? 'selected' : '' }}>Stock In</option>
                    <option value="out" {{ request('type') === 'out' ? 'selected' : '' }}>Stock Out</option>
                    <option value="adjustment" {{ request('type') === 'adjustment' ? 'selected' : '' }}>Adjustment</option>
                </select>
            </div>
            <div class="form-group col-sm-3 col-md-3 mb-2 mb-sm-0">
                <label for="start_date" class="small text-muted mb-1">Start Date</label>
                <input type="date" id="start_date" name="start_date"
                    class="form-control form-control-sm @error('start_date') is-invalid @enderror"
                    value="{{ request('start_date') }}">
                @error('start_date')
                <span class="invalid-feedback" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <div class="form-group col-sm-3 col-md-3 mb-2 mb-sm-0">
                <label for="end_date" class="small text-muted mb-1">End Date</label>
                <input type="date" id="end_date" name="end_date"
                    class="form-control form-control-sm @error('end_date') is-invalid @enderror"
                    value="{{ request('end_date') }}">
                @error('end_date')
                <span class="invalid-feedback" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <div class="form-group col-sm-3 col-md-4 mb-0 d-flex">
                <button type="submit" class="btn btn-primary btn-sm mr-2">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                @if (request('type') || request('start_date') || request('end_date') || request('stock_id'))
                    <a href="{{ route('stocks.movements') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-clean">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th>Type</th>
                        <th class="text-right">Change</th>
                        <th class="text-right">Balance</th>
                        <th class="text-right">Unit Cost</th>
                        <th>Recorded By</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td class="text-muted small num text-nowrap">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                            <td class="font-weight-medium">{{ $m->stock && $m->stock->product ? $m->stock->product->name : 'Deleted Stock' }}</td>
                            <td>{{ $m->stock && $m->stock->supplier ? $m->stock->supplier->supplier_name : '—' }}</td>
                            <td>
                                @if ($m->type === 'in')
                                    <span class="badge badge-soft-success">Stock In</span>
                                @elseif ($m->type === 'out')
                                    <span class="badge badge-soft-secondary">Stock Out</span>
                                @else
                                    <span class="badge badge-soft-warning">Adjustment</span>
                                @endif
                            </td>
                            <td class="text-right num font-weight-semibold {{ $m->quantity > 0 ? 'text-success' : 'text-danger' }}">
                                {{ $m->quantity > 0 ? '+' . $m->quantity : $m->quantity }}
                            </td>
                            <td class="text-right num">{{ $m->quantity_after }}</td>
                            <td class="text-right num">
                                {{ $m->unit_cost !== null ? $currency . ' ' . number_format($m->unit_cost, 2) : '—' }}
                            </td>
                            <td class="small">{{ $m->user ? $m->user->getFullname() : 'System' }}</td>
                            <td class="text-muted small">{{ $m->note ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                No stock movements recorded yet. Add stock or use the Stock In action in Inventory.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($movements->hasPages())
        <div class="card-footer bg-white">
            {{ $movements->links() }}
        </div>
    @endif
</div>
@endsection
