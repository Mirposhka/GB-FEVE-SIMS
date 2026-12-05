@extends('layouts.admin')

@section('title', 'Inventory')
@section('content-header', 'Inventory')

@section('content-actions')
    <a href="{{ route('stocks.movements') }}" class="btn btn-outline-secondary btn-sm mr-1">
        <i class="fas fa-history mr-1"></i> Stock-In Log
    </a>
    <a href="{{ route('stocks.create') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-plus mr-1"></i> Add Stock
    </a>
@endsection

@section('content')
@php
    $currency = config('settings.currency_symbol', '₱');
    $warningQty = (int) config('settings.warning_quantity', 10);
@endphp

<div class="row">
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Active SKUs</div>
                    <div class="metric-value">{{ number_format($summary->active_skus ?? 0) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-boxes"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Units on Hand</div>
                    <div class="metric-value">{{ number_format($summary->total_units ?? 0) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-cubes"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Retail Value</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($summary->retail_value ?? 0, 2) }}</div>
                </div>
                <div class="metric-icon metric-icon-success"><i class="fas fa-coins"></i></div>
            </div>
            <div class="small text-muted mt-2 pt-2 border-top num">
                Cost basis: {{ $currency }} {{ number_format($summary->cost_value ?? 0, 2) }}
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card {{ ($summary->low_count ?? 0) > 0 ? 'metric-card-warn' : '' }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Low / Out of Stock</div>
                    <div class="metric-value">{{ number_format($summary->low_count ?? 0) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
            <a href="{{ route('stocks.index', ['filter' => 'low']) }}" class="metric-link">Filter low stock</a>
        </div>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ $errors->first() }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
@endif

<div class="card">
    <div class="card-header bg-white">
        <form action="{{ route('stocks.index') }}" method="GET" class="form-row align-items-center">
            <div class="col-sm-5 col-md-4 mb-2 mb-sm-0">
                <label for="stock-search" class="sr-only">Search inventory</label>
                <input type="text" id="stock-search" name="search" class="form-control form-control-sm"
                    placeholder="Search product, barcode, or supplier..." value="{{ request('search') }}">
            </div>
            <div class="col-sm-3 col-md-2 mb-2 mb-sm-0">
                <label for="stock-filter" class="sr-only">Filter stock</label>
                <select id="stock-filter" name="filter" class="form-control form-control-sm">
                    <option value="">All stock</option>
                    <option value="low" {{ request('filter') === 'low' ? 'selected' : '' }}>Low stock</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                @if (request('search') || request('filter'))
                    <a href="{{ route('stocks.index') }}" class="btn btn-link btn-sm text-muted">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-clean">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th class="text-right">Cost</th>
                        <th class="text-right">Selling Price</th>
                        <th class="text-right">Margin</th>
                        <th class="text-right">Qty</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stocks as $stock)
                        @php
                            $productName = $stock->product->name ?? 'Deleted Product';
                            $margin = $stock->selling_price > 0
                                ? (($stock->selling_price - $stock->cost) / $stock->selling_price) * 100
                                : 0;
                        @endphp
                        <tr>
                            <td class="num text-muted">#{{ $stock->id }}</td>
                            <td class="font-weight-medium">{{ $productName }}</td>
                            <td class="text-muted">{{ $stock->supplier->supplier_name ?? 'No Supplier' }}</td>
                            <td class="text-right num">{{ $currency }} {{ number_format($stock->cost, 2) }}</td>
                            <td class="text-right num font-weight-medium">{{ $currency }} {{ number_format($stock->selling_price, 2) }}</td>
                            <td class="text-right">
                                <span class="badge {{ $margin >= 25 ? 'badge-soft-success' : ($margin > 0 ? 'badge-soft-warning' : 'badge-soft-danger') }} num">
                                    {{ number_format($margin, 0) }}%
                                </span>
                            </td>
                            <td class="text-right num">
                                <span class="{{ $stock->quantity <= 0 ? 'text-danger font-weight-bold' : ($warningQty > 0 && $stock->quantity <= $warningQty ? 'text-warning font-weight-bold' : 'font-weight-medium') }}">
                                    {{ number_format($stock->quantity) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $stock->status ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                    {{ $stock->status ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-right text-nowrap">
                                <button type="button" class="btn btn-outline-success btn-sm btn-restock"
                                    data-toggle="modal"
                                    data-target="#restockModal"
                                    data-action="{{ route('stocks.restock', $stock) }}"
                                    data-name="{{ $productName }}"
                                    data-cost="{{ number_format($stock->cost, 2, '.', '') }}"
                                    data-qty="{{ $stock->quantity }}"
                                    aria-label="Stock in {{ $productName }}" title="Stock In (Restock)">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <a href="{{ route('stocks.movements', ['stock_id' => $stock->id]) }}"
                                   class="btn btn-outline-secondary btn-sm"
                                   aria-label="History for {{ $productName }}" title="Movement History">
                                    <i class="fas fa-history"></i>
                                </a>
                                <a href="{{ route('stocks.edit', $stock) }}" class="btn btn-outline-secondary btn-sm"
                                   aria-label="Edit stock #{{ $stock->id }}" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                    data-url="{{ route('stocks.destroy', $stock) }}"
                                    data-label="stock #{{ $stock->id }}"
                                    aria-label="Delete stock #{{ $stock->id }}" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                @if (request('search') || request('filter'))
                                    No stock records match the current filter.
                                @else
                                    No stock records yet. <a href="{{ route('stocks.create') }}">Add stock</a> to sell items in POS.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($stocks->hasPages())
        <div class="card-footer bg-white">
            {{ $stocks->links() }}
        </div>
    @endif
</div>

<div class="modal fade" id="restockModal" tabindex="-1" role="dialog" aria-labelledby="restockModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" id="restockForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="restockModalLabel">Stock In</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">
                    Item: <strong id="restockItemName"></strong> (Current qty: <span id="restockCurrentQty" class="num"></span>)
                </p>

                <div class="form-row">
                    <div class="form-group col-6">
                        <label for="restock_quantity">Quantity In</label>
                        <input type="number" min="1" step="1" name="quantity" id="restock_quantity" class="form-control" value="1" required>
                    </div>
                    <div class="form-group col-6">
                        <label for="restock_cost">Unit Cost ({{ $currency }})</label>
                        <input type="number" min="0" step="0.01" name="unit_cost" id="restock_cost" class="form-control">
                    </div>
                </div>

                <div class="form-group mb-0">
                    <label for="restock_note">Note (optional)</label>
                    <input type="text" name="note" id="restock_note" class="form-control" maxlength="255" placeholder="Delivery reference, invoice #, etc.">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Record Stock In</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('js')
<script>
    $(function () {
        $('#restockModal').on('show.bs.modal', function (event) {
            const btn = $(event.relatedTarget);
            $('#restockForm').attr('action', btn.data('action'));
            $('#restockItemName').text(btn.data('name'));
            $('#restockCurrentQty').text(btn.data('qty'));
            $('#restock_cost').val(btn.data('cost'));
            $('#restock_quantity').val(1);
            $('#restock_note').val('');
        });
    });
</script>
@endsection
