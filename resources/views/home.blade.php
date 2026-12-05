@extends('layouts.admin')

@section('title', 'Dashboard')
@section('content-header', 'Business Overview')

@section('content-actions')
    <div class="d-inline-flex align-items-center">
        <div class="btn-group btn-group-sm mr-2" role="group" aria-label="Analytics timeframe">
            @foreach ([7 => '7D', 14 => '14D', 30 => '30D'] as $days => $label)
                <a href="{{ route('home', ['range' => $days]) }}"
                   class="btn {{ $range === $days ? 'btn-dark' : 'btn-outline-secondary' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <a href="{{ route('cart.index') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-cash-register mr-1"></i> Open POS
        </a>
    </div>
@endsection

@section('content')
@php
    $currency = config('settings.currency_symbol', '₱');
    $allTimeProfit = $income - $total_cogs;
    $allTimeMargin = $income > 0 ? ($allTimeProfit / $income) * 100 : 0;

    // SVG chart geometry (viewBox 760 x 250)
    $svgW = 760;
    $svgH = 250;
    $padL = 58;
    $padR = 16;
    $padT = 18;
    $padB = 34;
    $plotW = $svgW - $padL - $padR;
    $plotH = $svgH - $padT - $padB;
    $count = count($chartPoints);
    $xStep = $count > 1 ? $plotW / ($count - 1) : 0;

    $revCoords = [];
    $profitCoords = [];
    foreach ($chartPoints as $idx => $pt) {
        $x = $count > 1 ? $padL + ($idx * $xStep) : $padL + ($plotW / 2);
        $yRev = $padT + $plotH - (($pt['revenue'] / $chartMaxY) * $plotH);
        $yProf = $padT + $plotH - (($pt['profit'] / $chartMaxY) * $plotH);
        $revCoords[] = ['x' => round($x, 1), 'y' => round($yRev, 1), 'pt' => $pt];
        $profitCoords[] = ['x' => round($x, 1), 'y' => round($yProf, 1)];
    }

    $revLine = implode(' ', array_map(fn ($c) => $c['x'] . ',' . $c['y'], $revCoords));
    $profitLine = implode(' ', array_map(fn ($c) => $c['x'] . ',' . $c['y'], $profitCoords));
    $firstX = $revCoords[0]['x'] ?? $padL;
    $lastX = $revCoords[$count - 1]['x'] ?? ($padL + $plotW);
    $baseY = $padT + $plotH;
    $revArea = $revLine ? "M {$firstX},{$baseY} L " . implode(' L ', array_map(fn ($c) => $c['x'] . ',' . $c['y'], $revCoords)) . " L {$lastX},{$baseY} Z" : '';

    // Donut geometry (r=54, circumference=339.29)
    $circ = 2 * M_PI * 54;
    $profitShare = $period_revenue > 0 ? max(min($period_profit / $period_revenue, 1), 0) : 0;
    $cogsShare = $period_revenue > 0 ? max(min($period_cogs / $period_revenue, 1), 0) : 0;
    $profitDash = round($profitShare * $circ, 2);
    $cogsDash = round($cogsShare * $circ, 2);
@endphp

{{-- Primary Executive KPI Row --}}
<div class="row">
    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Revenue ({{ $range }}D)</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($period_revenue, 2) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-chart-line"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                <span class="text-muted">Today: <strong class="text-dark num">{{ $currency }} {{ number_format($income_today, 2) }}</strong></span>
                @if ($revenue_growth_pct !== null)
                    <span class="badge {{ $revenue_growth_pct >= 0 ? 'badge-soft-success' : 'badge-soft-danger' }} num">
                        {{ $revenue_growth_pct >= 0 ? '+' : '' }}{{ number_format($revenue_growth_pct, 1) }}%
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Est. Gross Profit ({{ $range }}D)</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($period_profit, 2) }}</div>
                </div>
                <div class="metric-icon metric-icon-success"><i class="fas fa-coins"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                <span class="text-muted">COGS: <span class="num">{{ $currency }} {{ number_format($period_cogs, 2) }}</span></span>
                <span class="badge badge-soft-success num">{{ number_format($period_margin, 1) }}% margin</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Avg. Order Value ({{ $range }}D)</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($avg_order_value, 2) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-receipt"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                <span class="text-muted"><strong class="text-dark num">{{ number_format($period_orders) }}</strong> orders ({{ $range }}D)</span>
                <a href="{{ route('orders.index') }}">All {{ number_format($orders_count) }}</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3 mb-3">
        <div class="metric-card {{ $low_stock_count > 0 ? 'metric-card-warn' : '' }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="metric-label">Inventory Retail Value</div>
                    <div class="metric-value">{{ $currency }} {{ number_format($inventory_retail_value, 2) }}</div>
                </div>
                <div class="metric-icon"><i class="fas fa-boxes"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                <span class="text-muted"><strong class="text-dark num">{{ number_format($inventory_units) }}</strong> units · {{ number_format($products_count) }} SKUs</span>
                <a href="{{ route('stocks.index', $low_stock_count > 0 ? ['filter' => 'low'] : []) }}"
                   class="{{ $low_stock_count > 0 ? 'text-warning font-weight-semibold' : '' }}">
                    {{ $low_stock_count }} low
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Main Analytics Row: Revenue vs Profit Trend + Margin & Financial Breakdown --}}
<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center py-3">
                <div>
                    <h2 class="h6 font-weight-bold mb-0">Revenue &amp; Profit Trend</h2>
                    <small class="text-muted">Collected revenue vs. estimated gross profit over the last {{ $range }} days</small>
                </div>
                <div class="d-flex align-items-center small mt-2 mt-sm-0">
                    <span class="chart-legend-item mr-3"><span class="legend-dot legend-primary"></span>Revenue</span>
                    <span class="chart-legend-item"><span class="legend-dot legend-success"></span>Est. Profit</span>
                </div>
            </div>
            <div class="card-body position-relative pt-2 pb-3">
                <div class="analytics-chart-wrap" id="salesChartWrap">
                    <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="analytics-svg" role="img" aria-label="Revenue and profit trend chart">
                        <defs>
                            <linearGradient id="revAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#2563eb" stop-opacity="0.18"/>
                                <stop offset="100%" stop-color="#2563eb" stop-opacity="0.01"/>
                            </linearGradient>
                        </defs>

                        {{-- Y-axis gridlines & labels --}}
                        @for ($t = 0; $t <= 4; $t++)
                            @php
                                $yVal = ($chartMaxY / 4) * (4 - $t);
                                $yPos = round($padT + ($plotH / 4) * $t, 1);
                            @endphp
                            <line x1="{{ $padL }}" y1="{{ $yPos }}" x2="{{ $svgW - $padR }}" y2="{{ $yPos }}"
                                  stroke="{{ $t === 4 ? '#cbd5e1' : '#f1f5f9' }}" stroke-width="1" />
                            <text x="{{ $padL - 8 }}" y="{{ $yPos + 4 }}" text-anchor="end" class="svg-axis-text">
                                {{ $currency }}{{ $yVal >= 1000 ? number_format($yVal / 1000, 1) . 'k' : number_format($yVal, 0) }}
                            </text>
                        @endfor

                        {{-- Revenue area + line --}}
                        @if ($revArea)
                            <path d="{{ $revArea }}" fill="url(#revAreaGrad)" />
                            <polyline points="{{ $revLine }}" fill="none" stroke="#2563eb" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round" />
                            <polyline points="{{ $profitLine }}" fill="none" stroke="#16a34a" stroke-width="2" stroke-dasharray="4 3" stroke-linejoin="round" stroke-linecap="round" />
                        @endif

                        {{-- Hover crosshair (controlled by JS) --}}
                        <line id="chartCrosshair" x1="0" y1="{{ $padT }}" x2="0" y2="{{ $baseY }}" stroke="#94a3b8" stroke-width="1" stroke-dasharray="3 3" style="display: none;" />

                        {{-- Data dots & X-axis labels --}}
                        @php $labelEvery = $range <= 7 ? 1 : ($range <= 14 ? 2 : 5); @endphp
                        @foreach ($revCoords as $idx => $c)
                            @if ($c['pt']['revenue'] > 0)
                                <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="3.5" fill="#2563eb" stroke="#ffffff" stroke-width="1.5" />
                                <circle cx="{{ $profitCoords[$idx]['x'] }}" cy="{{ $profitCoords[$idx]['y'] }}" r="3" fill="#16a34a" stroke="#ffffff" stroke-width="1.5" />
                            @endif

                            @if ($idx % $labelEvery === 0 || $idx === $count - 1)
                                <text x="{{ $c['x'] }}" y="{{ $svgH - 10 }}" text-anchor="middle" class="svg-axis-text">
                                    {{ $c['pt']['short'] }}
                                </text>
                            @endif

                            {{-- Invisible hit strip for smooth hover --}}
                            @php
                                $hitW = $count > 1 ? max($xStep, 12) : $plotW;
                                $hitX = max($padL, $c['x'] - ($hitW / 2));
                            @endphp
                            <rect x="{{ round($hitX, 1) }}" y="{{ $padT }}" width="{{ round($hitW, 1) }}" height="{{ $plotH }}"
                                  fill="transparent"
                                  class="chart-hit-target"
                                  data-x="{{ $c['x'] }}"
                                  data-date="{{ $c['pt']['label'] }}"
                                  data-orders="{{ $c['pt']['orders'] }}"
                                  data-revenue="{{ number_format($c['pt']['revenue'], 2) }}"
                                  data-profit="{{ number_format($c['pt']['profit'], 2) }}"
                                  data-margin="{{ number_format($c['pt']['margin'], 1) }}" />
                        @endforeach
                    </svg>

                    <div id="chartTooltip" class="analytics-tooltip" style="display: none;">
                        <div class="font-weight-bold mb-1" id="ttDate"></div>
                        <div class="d-flex justify-content-between"><span class="text-light-muted mr-3">Revenue</span><strong class="num" id="ttRev"></strong></div>
                        <div class="d-flex justify-content-between"><span class="text-light-muted mr-3">Est. Profit</span><strong class="num text-success-light" id="ttProfit"></strong></div>
                        <div class="d-flex justify-content-between"><span class="text-light-muted mr-3">Orders</span><span class="num" id="ttOrders"></span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header bg-white py-3">
                <h2 class="h6 font-weight-bold mb-0">Revenue Composition ({{ $range }}D)</h2>
                <small class="text-muted">Profit vs. cost of goods sold</small>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-center my-2">
                    <div class="donut-wrap">
                        <svg viewBox="0 0 140 140" width="148" height="148" role="img" aria-label="Gross margin donut chart">
                            <circle cx="70" cy="70" r="54" fill="none" stroke="#f1f5f9" stroke-width="14" />
                            @if ($period_revenue > 0)
                                <circle cx="70" cy="70" r="54" fill="none" stroke="#2563eb" stroke-width="14"
                                        stroke-dasharray="{{ $cogsDash }} {{ round($circ, 2) }}"
                                        transform="rotate(-90 70 70)" />
                                <circle cx="70" cy="70" r="54" fill="none" stroke="#16a34a" stroke-width="14"
                                        stroke-dasharray="{{ $profitDash }} {{ round($circ, 2) }}"
                                        stroke-dashoffset="{{ -$cogsDash }}"
                                        transform="rotate(-90 70 70)" />
                            @endif
                        </svg>
                        <div class="donut-center">
                            <div class="h5 font-weight-bold mb-0 num">{{ number_format($period_margin, 1) }}%</div>
                            <small class="text-muted">Gross Margin</small>
                        </div>
                    </div>
                </div>

                <div class="small mt-2">
                    <div class="d-flex justify-content-between py-2 border-top">
                        <span class="text-muted"><span class="legend-dot legend-success"></span>Est. Gross Profit</span>
                        <strong class="num">{{ $currency }} {{ number_format($period_profit, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-top">
                        <span class="text-muted"><span class="legend-dot legend-primary"></span>Cost of Goods (COGS)</span>
                        <strong class="num">{{ $currency }} {{ number_format($period_cogs, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-top">
                        <span class="text-muted">All-Time Collected</span>
                        <strong class="num">{{ $currency }} {{ number_format($income, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-top">
                        <span class="text-muted">Unpaid Receivables</span>
                        <strong class="num {{ $unpaid_balance > 0 ? 'text-danger' : 'text-muted' }}">{{ $currency }} {{ number_format($unpaid_balance, 2) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between pt-2 border-top">
                        <span class="text-muted">Inventory Cost Basis</span>
                        <strong class="num">{{ $currency }} {{ number_format($inventory_cost_value, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Operational Intelligence Row: Top Products Profitability + Recent Orders / Stock Activity --}}
<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <div>
                    <h2 class="h6 font-weight-bold mb-0">Top Products by Revenue</h2>
                    <small class="text-muted">Units sold, revenue, and estimated margin</small>
                </div>
                <a href="{{ route('products.index') }}" class="small">View catalog</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-clean">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="text-right">Sold</th>
                                <th class="text-right">Revenue</th>
                                <th class="text-right">Est. Profit</th>
                                <th class="text-right">Margin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($topProducts as $item)
                                <tr>
                                    <td class="font-weight-medium">{{ $item->name }}</td>
                                    <td class="text-right num">{{ number_format($item->units_sold) }}</td>
                                    <td class="text-right num">{{ $currency }} {{ number_format($item->revenue, 2) }}</td>
                                    <td class="text-right num text-success">{{ $currency }} {{ number_format($item->profit, 2) }}</td>
                                    <td class="text-right">
                                        <span class="badge {{ $item->margin >= 25 ? 'badge-soft-success' : 'badge-soft-warning' }} num">
                                            {{ number_format($item->margin, 0) }}%
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4 small">
                                        No product sales yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                <ul class="nav nav-pills nav-pills-sm" id="activityTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="orders-tab" data-toggle="pill" href="#tab-orders" role="tab" aria-controls="tab-orders" aria-selected="true">
                            Recent Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="movements-tab" data-toggle="pill" href="#tab-movements" role="tab" aria-controls="tab-movements" aria-selected="false">
                            Stock Activity
                        </a>
                    </li>
                </ul>
                <a href="{{ route('orders.index') }}" id="activityViewAll" class="small">View all</a>
            </div>
            <div class="card-body p-0 tab-content">
                <div class="tab-pane fade show active" id="tab-orders" role="tabpanel" aria-labelledby="orders-tab">
                    <div class="table-responsive">
                        <table class="table table-hover table-clean">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th class="text-right">Total</th>
                                    <th>Status</th>
                                    <th class="text-right">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    @php
                                        $orderTotal = $order->total();
                                        $orderReceived = $order->receivedAmount();
                                    @endphp
                                    <tr>
                                        <td class="num font-weight-medium">#{{ $order->id }}</td>
                                        <td>{{ $order->getCustomerName() }}</td>
                                        <td class="text-right num">{{ $currency }} {{ number_format($orderTotal, 2) }}</td>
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
                                        <td class="text-right text-muted small num text-nowrap">{{ $order->created_at->format('M j, H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4 small">No orders recorded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-movements" role="tabpanel" aria-labelledby="movements-tab">
                    <div class="table-responsive">
                        <table class="table table-hover table-clean">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th class="text-right">Change</th>
                                    <th class="text-right">Balance</th>
                                    <th class="text-right">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentMovements as $m)
                                    <tr>
                                        <td class="font-weight-medium">{{ $m->stock && $m->stock->product ? $m->stock->product->name : 'Deleted Stock' }}</td>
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
                                        <td class="text-right text-muted small num text-nowrap">{{ $m->created_at->format('M j, H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4 small">No stock movements yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
<script>
    $(function () {
        const currency = (window.APP && window.APP.currency_symbol) || '₱';
        const $wrap = $('#salesChartWrap');
        const $tooltip = $('#chartTooltip');
        const $crosshair = $('#chartCrosshair');

        $wrap.on('mouseenter mousemove', '.chart-hit-target', function (e) {
            const $el = $(this);
            const x = $el.data('x');
            $crosshair.attr('x1', x).attr('x2', x).show();

            $('#ttDate').text($el.data('date'));
            $('#ttRev').text(currency + ' ' + $el.data('revenue'));
            $('#ttProfit').text(currency + ' ' + $el.data('profit') + ' (' + $el.data('margin') + '%)');
            $('#ttOrders').text($el.data('orders'));

            const rect = $wrap[0].getBoundingClientRect();
            const relX = e.clientX - rect.left;
            const relY = e.clientY - rect.top;
            const ttW = $tooltip.outerWidth() || 170;
            const left = relX + 14 + ttW > rect.width ? Math.max(8, relX - ttW - 14) : relX + 14;
            const top = Math.max(8, relY - 36);

            $tooltip.css({ left: left + 'px', top: top + 'px' }).show();
        });

        $wrap.on('mouseleave', function () {
            $tooltip.hide();
            $crosshair.hide();
        });

        $('#orders-tab').on('shown.bs.tab', function () {
            $('#activityViewAll').attr('href', '{{ route('orders.index') }}').text('View all orders');
        });
        $('#movements-tab').on('shown.bs.tab', function () {
            $('#activityViewAll').attr('href', '{{ route('stocks.movements') }}').text('View full log');
        });
    });
</script>
@endsection
