@extends('layouts.admin')

@section('title', 'Orders')
@section('content-header', 'Orders')
@section('content-actions')
    <a href="{{ route('cart.index') }}" class="btn btn-primary btn-sm">
        <i class="fas fa-cash-register mr-1"></i> Open POS
    </a>
@endsection

@section('content')
@php $currency = config('settings.currency_symbol', '₱'); @endphp

<div class="row">
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Orders</div>
                    <div class="metric-value">{{ number_format($orderCount) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Gross Sales</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($total, 2) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-chart-line"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Collected</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($receivedAmount, 2) }}</div>
                </div>
                <div class="metric-icon metric-icon-success"><i class="fas fa-wallet"></i></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card {{ $unpaidAmount > 0 ? 'metric-card-warn' : '' }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Unpaid Balance</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($unpaidAmount, 2) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-hourglass-half"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white">
        <form action="{{ route('orders.index') }}" method="GET" class="form-row align-items-end">
            <div class="form-group col-sm-4 col-md-3 mb-2 mb-sm-0">
                <label for="start_date" class="small text-muted mb-1">Start Date</label>
                <input type="date" id="start_date" name="start_date"
                    class="form-control form-control-sm @error('start_date') is-invalid @enderror"
                    value="{{ request('start_date') }}">
                @error('start_date')
                <span class="invalid-feedback" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <div class="form-group col-sm-4 col-md-3 mb-2 mb-sm-0">
                <label for="end_date" class="small text-muted mb-1">End Date</label>
                <input type="date" id="end_date" name="end_date"
                    class="form-control form-control-sm @error('end_date') is-invalid @enderror"
                    value="{{ request('end_date') }}">
                @error('end_date')
                <span class="invalid-feedback" role="alert">{{ $message }}</span>
                @enderror
            </div>
            <div class="form-group col-sm-4 col-md-6 mb-0 d-flex">
                <button class="btn btn-primary btn-sm mr-2" type="submit">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                @if (request('start_date') || request('end_date'))
                    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-clean">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th class="text-right">Total</th>
                        <th class="text-right">Received</th>
                        <th>Status</th>
                        <th class="text-right">Balance</th>
                        <th class="text-right">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php
                            $orderTotal = $order->total();
                            $orderReceived = $order->receivedAmount();
                        @endphp
                        <tr>
                            <td class="num font-weight-medium">#{{ $order->id }}</td>
                            <td>{{ $order->getCustomerName() }}</td>
                            <td class="text-right num">{{ $currency }} {{ number_format($orderTotal, 2) }}</td>
                            <td class="text-right num">{{ $currency }} {{ number_format($orderReceived, 2) }}</td>
                            <td>
                                @if ($orderReceived == 0)
                                    <span class="badge badge-soft-danger">Unpaid</span>
                                @elseif ($orderReceived < $orderTotal)
                                    <span class="badge badge-soft-warning">Partial</span>
                                @elseif ($orderReceived == $orderTotal)
                                    <span class="badge badge-soft-success">Paid</span>
                                @else
                                    <span class="badge badge-soft-info">Change Due</span>
                                @endif
                            </td>
                            <td class="text-right num">{{ $currency }} {{ number_format($orderTotal - $orderReceived, 2) }}</td>
                            <td class="text-right text-muted small num text-nowrap">{{ $order->created_at->format('M j, Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                @if (request('start_date') || request('end_date'))
                                    No orders found for the selected date range.
                                @else
                                    No orders yet. Complete a sale in Point of Sale to record one.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($orders->count())
                    <tfoot>
                        <tr>
                            <th colspan="2" class="text-muted small text-uppercase">Filtered Totals</th>
                            <th class="text-right num">{{ $currency }} {{ number_format($total, 2) }}</th>
                            <th class="text-right num">{{ $currency }} {{ number_format($receivedAmount, 2) }}</th>
                            <th colspan="3"></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    @if ($orders->hasPages())
        <div class="card-footer bg-white">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
