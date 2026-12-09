<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockOpnameSession;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Get dashboard top metric cards
     */
    public function getDashboardMetrics(): array
    {
        $totalVariants = ProductVariant::where('is_active', true)->count();
        $totalProducts = Product::where('is_active', true)->count();

        $totalPhysicalStock = (int) ProductVariant::where('is_active', true)->sum('physical_stock');
        $totalReservedStock = (int) ProductVariant::where('is_active', true)->sum('reserved_stock');
        $totalAvailableStock = max(0, $totalPhysicalStock - $totalReservedStock);

        $lowStockVariantsCount = ProductVariant::where('is_active', true)
            ->whereRaw('physical_stock <= min_stock_threshold')
            ->count();

        $outOfStockVariantsCount = ProductVariant::where('is_active', true)
            ->whereRaw('physical_stock <= 0')
            ->count();

        $todayOrdersCount = Order::whereDate('created_at', Carbon::today())->count();
        $pendingPaymentsCount = Order::where('payment_status', Order::PAYMENT_PENDING)->count();
        $paidOrdersCount = Order::where('payment_status', Order::PAYMENT_PAID)
            ->where('fulfillment_status', '!=', Order::FULFILL_CANCELLED)
            ->count();

        $totalSalesRevenue = (float) Order::where('payment_status', Order::PAYMENT_PAID)
            ->where('fulfillment_status', '!=', Order::FULFILL_CANCELLED)
            ->sum('total_amount');
        $todaySalesRevenue = (float) Order::where('payment_status', Order::PAYMENT_PAID)
            ->where('fulfillment_status', '!=', Order::FULFILL_CANCELLED)
            ->whereDate('paid_at', Carbon::today())
            ->sum('total_amount');

        return [
            'total_products' => $totalProducts,
            'total_variants' => $totalVariants,
            'total_physical_stock' => $totalPhysicalStock,
            'total_reserved_stock' => $totalReservedStock,
            'total_available_stock' => $totalAvailableStock,
            'low_stock_count' => $lowStockVariantsCount,
            'out_of_stock_count' => $outOfStockVariantsCount,
            'today_orders_count' => $todayOrdersCount,
            'pending_payments_count' => $pendingPaymentsCount,
            'paid_orders_count' => $paidOrdersCount,
            'total_sales_revenue' => $totalSalesRevenue,
            'today_sales_revenue' => $todaySalesRevenue,
        ];
    }

    /**
     * Get sales chart data for Chart.js
     * @param int $days (e.g. 7, 14, 30)
     */
    public function getSalesChartData(int $days = 14): array
    {
        $startDate = Carbon::today()->subDays($days - 1);
        $labels = [];
        $salesData = [];
        $ordersCountData = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i);
            $formattedDate = $date->format('d M');
            $labels[] = $formattedDate;

            $paidOrders = Order::where('payment_status', Order::PAYMENT_PAID)
                ->where('fulfillment_status', '!=', Order::FULFILL_CANCELLED)
                ->whereDate('paid_at', $date)
                ->get();

            $salesData[] = (float) $paidOrders->sum('total_amount');
            $ordersCountData[] = $paidOrders->count();
        }

        return [
            'labels' => $labels,
            'revenue' => $salesData,
            'order_counts' => $ordersCountData,
        ];
    }

    /**
     * Get stock movement trends (Stock In vs Stock Out)
     */
    public function getStockMovementChartData(int $days = 14): array
    {
        $startDate = Carbon::today()->subDays($days - 1);
        $labels = [];
        $stockInData = [];
        $stockOutData = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i);
            $labels[] = $date->format('d M');

            $in = StockMovement::whereIn('type', [StockMovement::TYPE_STOCK_IN, StockMovement::TYPE_INITIAL])
                ->whereDate('created_at', $date)
                ->sum('quantity');

            $out = StockMovement::whereIn('type', [StockMovement::TYPE_STOCK_OUT, StockMovement::TYPE_ONLINE_SALE])
                ->whereDate('created_at', $date)
                ->sum(DB::raw('ABS(quantity)'));

            $stockInData[] = (int) $in;
            $stockOutData[] = (int) $out;
        }

        return [
            'labels' => $labels,
            'stock_in' => $stockInData,
            'stock_out' => $stockOutData,
        ];
    }

    /**
     * Fast-Moving, Slow-Moving, and Non-Moving SKU analysis
     */
    public function getVelocityAnalysis(
        Carbon $startDate,
        Carbon $endDate,
        int $fastMovingMin = 10,
        int $slowMovingMax = 9
    ): array {
        // Query paid online sales in period
        $salesPerVariant = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', Order::PAYMENT_PAID)
            ->where('orders.fulfillment_status', '!=', Order::FULFILL_CANCELLED)
            ->whereBetween('orders.paid_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->select(
                'order_items.product_variant_id',
                DB::raw('SUM(order_items.quantity) as total_units_sold'),
                DB::raw('SUM(order_items.subtotal) as total_revenue'),
                DB::raw('SUM((order_items.unit_price - order_items.cost_price) * order_items.quantity) as gross_profit'),
                DB::raw('MAX(orders.paid_at) as last_sold_date')
            )
            ->groupBy('order_items.product_variant_id')
            ->get()
            ->keyBy('product_variant_id');

        // Also aggregate stock_out movements (manual stock-out + online_sale) in period
        $stockOutPerVariant = DB::table('stock_movements')
            ->whereIn('type', [StockMovement::TYPE_ONLINE_SALE, StockMovement::TYPE_STOCK_OUT])
            ->whereBetween('created_at', [$startDate->copy()->startOfDay(), $endDate->copy()->endOfDay()])
            ->select(
                'product_variant_id',
                DB::raw('SUM(ABS(quantity)) as total_units_out'),
                DB::raw('MAX(created_at) as last_out_date')
            )
            ->groupBy('product_variant_id')
            ->get()
            ->keyBy('product_variant_id');

        $allVariants = ProductVariant::with(['product.category'])->where('is_active', true)->get();

        $fastMoving = collect();
        $slowMoving = collect();
        $nonMoving = collect();

        foreach ($allVariants as $variant) {
            $soldInfo = $salesPerVariant->get($variant->id);
            $outInfo = $stockOutPerVariant->get($variant->id);
            $unitsFromSales = $soldInfo ? (int) $soldInfo->total_units_sold : 0;
            $unitsFromMovements = $outInfo ? (int) $outInfo->total_units_out : 0;
            $unitsSold = max($unitsFromSales, $unitsFromMovements);
            $revenue = $soldInfo ? (float) $soldInfo->total_revenue : 0.00;
            $profit = $soldInfo ? (float) $soldInfo->gross_profit : 0.00;
            $lastDate = $soldInfo?->last_sold_date ?? $outInfo?->last_out_date;
            $lastSold = $lastDate ? Carbon::parse($lastDate)->format('d M Y H:i') : null;

            $itemData = [
                'variant_id' => $variant->id,
                'sku' => $variant->sku,
                'product_name' => $variant->product?->name ?? '-',
                'category_name' => $variant->product?->category?->name ?? '-',
                'size' => $variant->size,
                'color' => $variant->color,
                'current_physical_stock' => $variant->physical_stock,
                'current_available_stock' => $variant->available_stock,
                'cost_price' => $variant->cost_price,
                'selling_price' => $variant->price,
                'units_sold' => $unitsSold,
                'total_revenue' => $revenue,
                'gross_profit' => $profit,
                'last_sold_at' => $lastSold,
            ];

            if ($unitsSold >= $fastMovingMin) {
                $itemData['category_classification'] = 'Fast-Moving';
                $fastMoving->push($itemData);
            } elseif ($unitsSold > 0 && $unitsSold <= $slowMovingMax) {
                $itemData['category_classification'] = 'Slow-Moving';
                $slowMoving->push($itemData);
            } else {
                $itemData['category_classification'] = 'Non-Moving';
                $nonMoving->push($itemData);
            }
        }

        return [
            'period' => [
                'start' => $startDate->format('d M Y'),
                'end' => $endDate->format('d M Y'),
                'days' => $startDate->diffInDays($endDate) + 1,
            ],
            'thresholds' => [
                'fast_min' => $fastMovingMin,
                'slow_max' => $slowMovingMax,
            ],
            'fast_moving' => $fastMoving->sortByDesc('units_sold')->values(),
            'slow_moving' => $slowMoving->sortByDesc('units_sold')->values(),
            'non_moving' => $nonMoving->sortBy('current_physical_stock')->values(),
            'counts' => [
                'fast' => $fastMoving->count(),
                'slow' => $slowMoving->count(),
                'non' => $nonMoving->count(),
                'total' => $allVariants->count(),
            ],
        ];
    }
}
