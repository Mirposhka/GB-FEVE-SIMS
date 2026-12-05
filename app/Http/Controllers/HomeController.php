<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $range = in_array((int) $request->input('range', 30), [7, 14, 30], true)
            ? (int) $request->input('range', 30)
            : 30;

        $todayStart = now()->startOfDay()->toDateTimeString();
        $periodStart = now()->subDays($range - 1)->startOfDay();
        $prevPeriodStart = (clone $periodStart)->subDays($range);

        $orderMetricsBase = DB::table('orders')
            ->leftJoin(
                DB::raw('(SELECT oi.order_id, SUM(oi.selling_price) AS order_total, SUM(oi.quantity * COALESCE(s.cost, 0)) AS order_cogs FROM order_items oi LEFT JOIN stocks s ON oi.stock_id = s.id GROUP BY oi.order_id) AS oi'),
                'orders.id',
                '=',
                'oi.order_id'
            )
            ->leftJoin(
                DB::raw('(SELECT order_id, SUM(amount) AS received_total FROM payments GROUP BY order_id) AS p'),
                'orders.id',
                '=',
                'p.order_id'
            );

        $collectedExpr = 'CASE WHEN COALESCE(p.received_total, 0) > COALESCE(oi.order_total, 0) THEN COALESCE(oi.order_total, 0) ELSE COALESCE(p.received_total, 0) END';

        // All-time + today stats
        $overall = (clone $orderMetricsBase)
            ->selectRaw("
                COUNT(orders.id) AS orders_count,
                COALESCE(SUM({$collectedExpr}), 0) AS total_revenue,
                COALESCE(SUM(COALESCE(oi.order_total, 0)), 0) AS gross_sales,
                COALESCE(SUM(COALESCE(oi.order_cogs, 0)), 0) AS total_cogs,
                COALESCE(SUM(CASE WHEN orders.created_at >= ? THEN ({$collectedExpr}) ELSE 0 END), 0) AS revenue_today,
                COALESCE(SUM(CASE WHEN orders.created_at >= ? THEN 1 ELSE 0 END), 0) AS orders_today,
                COALESCE(SUM(CASE WHEN COALESCE(oi.order_total, 0) > COALESCE(p.received_total, 0) THEN COALESCE(oi.order_total, 0) - COALESCE(p.received_total, 0) ELSE 0 END), 0) AS unpaid_balance
            ", [$todayStart, $todayStart])
            ->first();

        // Current selected period stats
        $period = (clone $orderMetricsBase)
            ->where('orders.created_at', '>=', $periodStart->toDateTimeString())
            ->selectRaw("
                COUNT(orders.id) AS orders_count,
                COALESCE(SUM({$collectedExpr}), 0) AS revenue,
                COALESCE(SUM(COALESCE(oi.order_total, 0)), 0) AS gross_sales,
                COALESCE(SUM(COALESCE(oi.order_cogs, 0)), 0) AS cogs
            ")
            ->first();

        // Previous period revenue for growth delta
        $prevRevenue = (float) ((clone $orderMetricsBase)
            ->where('orders.created_at', '>=', $prevPeriodStart->toDateTimeString())
            ->where('orders.created_at', '<', $periodStart->toDateTimeString())
            ->selectRaw("COALESCE(SUM({$collectedExpr}), 0) AS revenue")
            ->value('revenue') ?? 0);

        $periodRevenue = (float) ($period->revenue ?? 0);
        $periodCogs = (float) ($period->cogs ?? 0);
        $periodProfit = $periodRevenue - $periodCogs;
        $periodMargin = $periodRevenue > 0 ? ($periodProfit / $periodRevenue) * 100 : 0;
        $periodOrders = (int) ($period->orders_count ?? 0);
        $avgOrderValue = $periodOrders > 0 ? $periodRevenue / $periodOrders : 0;
        $revenueGrowthPct = $prevRevenue > 0
            ? (($periodRevenue - $prevRevenue) / $prevRevenue) * 100
            : null;

        // Daily series for interactive SVG chart
        $dailyRows = (clone $orderMetricsBase)
            ->where('orders.created_at', '>=', $periodStart->toDateTimeString())
            ->selectRaw("
                DATE(orders.created_at) AS sale_date,
                COUNT(orders.id) AS orders_count,
                COALESCE(SUM({$collectedExpr}), 0) AS revenue,
                COALESCE(SUM(COALESCE(oi.order_cogs, 0)), 0) AS cogs
            ")
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->get()
            ->keyBy('sale_date');

        $chartPoints = [];
        for ($i = 0; $i < $range; $i++) {
            $day = (clone $periodStart)->addDays($i);
            $key = $day->format('Y-m-d');
            $row = $dailyRows->get($key);
            $rev = $row ? (float) $row->revenue : 0.0;
            $cogs = $row ? (float) $row->cogs : 0.0;
            $profit = max($rev - $cogs, 0.0);

            $chartPoints[] = [
                'date' => $key,
                'label' => $day->format('M j'),
                'short' => $range <= 7 ? $day->format('D') : $day->format('M j'),
                'orders' => $row ? (int) $row->orders_count : 0,
                'revenue' => round($rev, 2),
                'cogs' => round($cogs, 2),
                'profit' => round($profit, 2),
                'margin' => $rev > 0 ? round(($profit / $rev) * 100, 1) : 0.0,
            ];
        }

        $rawMax = max(array_column($chartPoints, 'revenue') ?: [0]);
        $chartMaxY = $this->niceCeiling($rawMax);

        // Inventory valuation & health
        $warningQty = (int) config('settings.warning_quantity', 0);
        $lowThreshold = $warningQty > 0 ? $warningQty : 0;
        $inventoryStats = DB::table('stocks')
            ->where('status', true)
            ->selectRaw('
                COALESCE(SUM(quantity), 0) AS total_units,
                COALESCE(SUM(quantity * cost), 0) AS cost_value,
                COALESCE(SUM(quantity * selling_price), 0) AS retail_value,
                COALESCE(SUM(CASE WHEN quantity <= ? THEN 1 ELSE 0 END), 0) AS low_stock_count
            ', [$lowThreshold])
            ->first();

        // Top performing products with profit & margin
        $topProducts = DB::table('order_items')
            ->join('stocks', 'order_items.stock_id', '=', 'stocks.id')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->selectRaw('
                products.id,
                products.name,
                SUM(order_items.quantity) AS units_sold,
                SUM(order_items.selling_price) AS revenue,
                SUM(order_items.quantity * stocks.cost) AS cogs
            ')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('revenue')
            ->limit(6)
            ->get()
            ->map(function ($row) {
                $rev = (float) $row->revenue;
                $cogs = (float) $row->cogs;
                $row->profit = $rev - $cogs;
                $row->margin = $rev > 0 ? ($row->profit / $rev) * 100 : 0;
                return $row;
            });

        $recentOrders = Order::with(['customer', 'items', 'payments'])
            ->latest()
            ->limit(6)
            ->get();

        $recentMovements = StockMovement::with(['stock.product', 'user'])
            ->latest()
            ->limit(6)
            ->get();

        return view('home', [
            'range' => $range,
            'orders_count' => (int) ($overall->orders_count ?? 0),
            'orders_today' => (int) ($overall->orders_today ?? 0),
            'income' => (float) ($overall->total_revenue ?? 0),
            'income_today' => (float) ($overall->revenue_today ?? 0),
            'gross_sales' => (float) ($overall->gross_sales ?? 0),
            'total_cogs' => (float) ($overall->total_cogs ?? 0),
            'unpaid_balance' => (float) ($overall->unpaid_balance ?? 0),
            'period_revenue' => $periodRevenue,
            'period_cogs' => $periodCogs,
            'period_profit' => $periodProfit,
            'period_margin' => $periodMargin,
            'period_orders' => $periodOrders,
            'avg_order_value' => $avgOrderValue,
            'revenue_growth_pct' => $revenueGrowthPct,
            'customers_count' => Customer::count(),
            'products_count' => Product::count(),
            'low_stock_count' => (int) ($inventoryStats->low_stock_count ?? 0),
            'inventory_units' => (int) ($inventoryStats->total_units ?? 0),
            'inventory_cost_value' => (float) ($inventoryStats->cost_value ?? 0),
            'inventory_retail_value' => (float) ($inventoryStats->retail_value ?? 0),
            'chartPoints' => $chartPoints,
            'chartMaxY' => $chartMaxY,
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
            'recentMovements' => $recentMovements,
        ]);
    }

    private function niceCeiling(float $value): float
    {
        if ($value <= 0) {
            return 100.0;
        }

        $magnitude = pow(10, floor(log10($value)));
        $normalized = $value / $magnitude;

        if ($normalized <= 1.2) {
            $step = 1.2;
        } elseif ($normalized <= 2) {
            $step = 2;
        } elseif ($normalized <= 4) {
            $step = 4;
        } elseif ($normalized <= 6) {
            $step = 6;
        } elseif ($normalized <= 8) {
            $step = 8;
        } else {
            $step = 10;
        }

        return (float) ($step * $magnitude);
    }
}
