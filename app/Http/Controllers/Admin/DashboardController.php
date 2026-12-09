<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameSession;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService
    ) {}

    public function index(Request $request)
    {
        $metrics = $this->analyticsService->getDashboardMetrics();

        $days = in_array((int) $request->input('chart_days', 14), [7, 14, 30], true)
            ? (int) $request->input('chart_days', 14)
            : 14;
        $salesChartData = $this->analyticsService->getSalesChartData($days);
        $movementChartData = $this->analyticsService->getStockMovementChartData($days);

        // Low stock products alert
        $lowStockVariants = ProductVariant::with(['product.category'])
            ->where('is_active', true)
            ->whereRaw('physical_stock <= min_stock_threshold')
            ->orderBy('physical_stock')
            ->take(10)
            ->get();

        // Products with largest stock opname discrepancies
        $topDiscrepancies = StockOpnameItem::with(['productVariant.product', 'session', 'location'])
            ->whereNotNull('physical_count')
            ->where('difference_units', '!=', 0)
            ->orderByRaw('ABS(difference_units) DESC')
            ->take(8)
            ->get();

        // Orders needing admin processing (paid, awaiting_processing or processing)
        $ordersToProcess = Order::with(['items', 'payment'])
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereIn('fulfillment_status', [Order::FULFILL_AWAITING_PROCESSING, Order::FULFILL_PROCESSING])
            ->oldest('paid_at')
            ->take(8)
            ->get();

        // Recent orders
        $recentOrders = Order::with(['items', 'payment'])
            ->latest()
            ->take(8)
            ->get();

        // Recent stock opname sessions
        $recentSessions = StockOpnameSession::with(['warehouse', 'location', 'creator'])
            ->latest()
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'metrics',
            'salesChartData',
            'movementChartData',
            'lowStockVariants',
            'topDiscrepancies',
            'ordersToProcess',
            'recentOrders',
            'recentSessions',
            'days'
        ));
    }
}
