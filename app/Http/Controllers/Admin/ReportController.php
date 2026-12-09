<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockOpnameSession;
use App\Models\Warehouse;
use App\Services\AnalyticsService;
use App\Services\ExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService,
        protected ExportService $exportService
    ) {}

    public function index(Request $request)
    {
        $hasAction = $request->hasAny(['type', 'export', 'print', 'start_date', 'end_date']);

        $validated = $request->validate([
            'type' => [
                $hasAction ? 'required' : 'nullable',
                'in:current_stock,stock_in,stock_out,stock_opname,stock_adjustments,sales,payments',
            ],
            'start_date' => [$hasAction ? 'required' : 'nullable', 'date'],
            'end_date' => [$hasAction ? 'required' : 'nullable', 'date', 'after_or_equal:start_date'],
            'export' => ['nullable', 'in:pdf,excel,xlsx'],
            'print' => ['nullable', 'in:true,false,1,0'],
        ], [
            'type.required' => 'Jenis laporan wajib dipilih.',
            'type.in' => 'Jenis laporan tidak valid.',
            'start_date.required' => 'Tanggal awal periode laporan wajib dipilih.',
            'end_date.required' => 'Tanggal akhir periode laporan wajib dipilih.',
            'end_date.after_or_equal' => 'Tanggal awal tidak boleh melebihi tanggal akhir.',
            'export.in' => 'Format ekspor hanya mendukung PDF atau Excel.',
        ]);

        $reportType = $validated['type'] ?? 'current_stock';
        $warehouses = Warehouse::where('is_active', true)->get();
        $categories = Category::where('is_active', true)->get();

        $startDate = $validated['start_date'] ?? Carbon::today()->startOfMonth()->toDateString();
        $endDate = $validated['end_date'] ?? Carbon::today()->toDateString();

        $data = $this->fetchReportData($reportType, $request, $startDate, $endDate);

        if (!empty($validated['export'])) {
            if ($data['items']->isEmpty()) {
                return back()->with('error', 'Tidak ada data laporan pada periode yang dipilih untuk diekspor.');
            }

            try {
                return $this->exportDocument($validated['export'], $reportType, $data, $startDate, $endDate);
            } catch (\Throwable $e) {
                return back()->with('error', 'Gagal membuat dokumen laporan: ' . $e->getMessage());
            }
        }

        if (($validated['print'] ?? null) === 'true' || ($validated['print'] ?? null) === '1') {
            return view('admin.reports.print', compact('reportType', 'data', 'startDate', 'endDate'));
        }

        return view('admin.reports.index', compact(
            'reportType',
            'data',
            'warehouses',
            'categories',
            'startDate',
            'endDate'
        ));
    }

    protected function fetchReportData(string $type, Request $request, string $startDate, string $endDate)
    {
        return match($type) {
            'current_stock' => $this->getCurrentStockReport($request),
            'stock_in' => $this->getStockInReport($request, $startDate, $endDate),
            'stock_out' => $this->getStockOutReport($request, $startDate, $endDate),
            'stock_opname' => $this->getStockOpnameReport($request, $startDate, $endDate),
            'stock_adjustments' => $this->getStockAdjustmentsReport($request, $startDate, $endDate),
            'sales' => $this->getSalesReport($request, $startDate, $endDate),
            'payments' => $this->getPaymentsReport($request, $startDate, $endDate),
            default => $this->getCurrentStockReport($request),
        };
    }

    protected function getCurrentStockReport(Request $request)
    {
        $query = ProductVariant::with(['product.category']);

        if ($catId = $request->input('category_id')) {
            $query->whereHas('product', function ($p) use ($catId) {
                $p->where('category_id', $catId);
            });
        }

        $variants = $query->get();

        $totalPhysical = $variants->sum('physical_stock');
        $totalReserved = $variants->sum('reserved_stock');
        $totalAvailable = $variants->sum('available_stock');
        $totalCostValue = $variants->sum(fn($v) => $v->physical_stock * (float) $v->cost_price);
        $totalSalesValue = $variants->sum(fn($v) => $v->physical_stock * (float) $v->price);

        return [
            'items' => $variants,
            'summary' => [
                'total_physical' => $totalPhysical,
                'total_reserved' => $totalReserved,
                'total_available' => $totalAvailable,
                'total_cost_value' => $totalCostValue,
                'total_sales_value' => $totalSalesValue,
                'potential_gross_margin' => $totalSalesValue - $totalCostValue,
            ],
        ];
    }

    protected function getStockInReport(Request $request, string $startDate, string $endDate)
    {
        $query = StockMovement::with(['productVariant.product', 'warehouse', 'user'])
            ->whereIn('type', [StockMovement::TYPE_STOCK_IN, StockMovement::TYPE_INITIAL])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($whId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $whId);
        }

        $movements = $query->latest()->get();

        return [
            'items' => $movements,
            'summary' => [
                'total_transactions' => $movements->count(),
                'total_units' => $movements->sum('quantity'),
                'total_value' => $movements->sum(fn($m) => $m->quantity * (float) $m->cost_price_at_moment),
            ],
        ];
    }

    protected function getStockOutReport(Request $request, string $startDate, string $endDate)
    {
        $query = StockMovement::with(['productVariant.product', 'warehouse', 'user'])
            ->whereIn('type', [StockMovement::TYPE_STOCK_OUT, StockMovement::TYPE_ONLINE_SALE])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate);

        if ($whId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $whId);
        }

        $movements = $query->latest()->get();

        return [
            'items' => $movements,
            'summary' => [
                'total_transactions' => $movements->count(),
                'total_units' => abs($movements->sum('quantity')),
                'total_value' => abs($movements->sum(fn($m) => $m->quantity * (float) $m->cost_price_at_moment)),
            ],
        ];
    }

    protected function getStockOpnameReport(Request $request, string $startDate, string $endDate)
    {
        $query = StockOpnameSession::with(['warehouse', 'location', 'creator', 'items'])
            ->whereDate('session_date', '>=', $startDate)
            ->whereDate('session_date', '<=', $endDate);

        if ($whId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $whId);
        }

        $sessions = $query->latest()->get();

        return [
            'items' => $sessions,
            'summary' => [
                'total_sessions' => $sessions->count(),
                'total_checked_sku' => $sessions->sum('total_items_checked'),
                'net_discrepancy_units' => $sessions->sum('total_discrepancy_units'),
                'net_discrepancy_value' => $sessions->sum('total_discrepancy_value'),
            ],
        ];
    }

    protected function getStockAdjustmentsReport(Request $request, string $startDate, string $endDate)
    {
        $query = StockAdjustment::with(['warehouse', 'approver', 'session', 'items.productVariant.product'])
            ->whereDate('adjustment_date', '>=', $startDate)
            ->whereDate('adjustment_date', '<=', $endDate);

        if ($whId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $whId);
        }

        $adjustments = $query->latest()->get();

        return [
            'items' => $adjustments,
            'summary' => [
                'total_adjustments' => $adjustments->count(),
                'net_variance_units' => $adjustments->sum('total_variance_units'),
                'net_variance_value' => $adjustments->sum('total_variance_value'),
            ],
        ];
    }

    protected function getSalesReport(Request $request, string $startDate, string $endDate)
    {
        $orders = Order::with(['items', 'payment'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->latest()
            ->get();

        $paidOrders = $orders->filter(fn ($order) => $order->payment_status === Order::PAYMENT_PAID && $order->fulfillment_status !== Order::FULFILL_CANCELLED);
        $totalRevenue = (float) $paidOrders->sum('total_amount');
        $totalSubtotal = (float) $paidOrders->sum('subtotal');
        $totalShippingCost = (float) $paidOrders->sum('shipping_cost');

        $totalCogs = 0;
        $totalUnitsSold = 0;
        foreach ($paidOrders as $order) {
            foreach ($order->items as $item) {
                $totalCogs += ((float) $item->cost_price * $item->quantity);
                $totalUnitsSold += $item->quantity;
            }
        }

        $grossMargin = $totalSubtotal - $totalCogs;
        $marginPercentage = $totalSubtotal > 0 ? ($grossMargin / $totalSubtotal) * 100 : 0;

        return [
            'items' => $orders,
            'summary' => [
                'total_orders' => $orders->count(),
                'paid_orders' => $paidOrders->count(),
                'total_units_sold' => $totalUnitsSold,
                'total_revenue' => $totalRevenue,
                'total_subtotal' => $totalSubtotal,
                'total_cogs' => $totalCogs,
                'gross_margin' => $grossMargin,
                'margin_percentage' => round($marginPercentage, 2),
                'total_shipping_cost' => $totalShippingCost,
            ],
        ];
    }

    protected function getPaymentsReport(Request $request, string $startDate, string $endDate)
    {
        $payments = Payment::with('order')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->latest()
            ->get();

        return [
            'items' => $payments,
            'summary' => [
                'total_transactions' => $payments->count(),
                'settled_count' => $payments->where('transaction_status', 'settlement')->count(),
                'pending_count' => $payments->where('transaction_status', 'pending')->count(),
                'failed_count' => $payments->whereIn('transaction_status', ['expire', 'cancel', 'deny'])->count(),
                'settled_amount' => $payments->where('transaction_status', 'settlement')->sum('gross_amount'),
            ],
        ];
    }

    protected function exportDocument(string $format, string $type, array $data, string $startDate, string $endDate)
    {
        $title = match($type) {
            'current_stock' => "LAPORAN STOK SAAT INI & PENILAIAN PERSEDIAAN - IT'S VOW",
            'stock_in' => "LAPORAN MUTASI STOK MASUK - IT'S VOW",
            'stock_out' => "LAPORAN MUTASI STOK KELUAR - IT'S VOW",
            'stock_opname' => "LAPORAN HASIL STOCK OPNAME - IT'S VOW",
            'stock_adjustments' => "LAPORAN RIWAYAT PENYESUAIAN STOK - IT'S VOW",
            'sales' => "LAPORAN PESANAN & PENJUALAN - IT'S VOW",
            'payments' => "LAPORAN TRANSAKSI PEMBAYARAN MIDTRANS - IT'S VOW",
            default => "LAPORAN OPERASIONAL - IT'S VOW",
        };

        $meta = ["Periode: {$startDate} s/d {$endDate}", 'Dicetak: ' . date('d/m/Y H:i') . ' WIB'];
        [$headers, $rows] = $this->buildReportTable($type, $data);

        if ($format === 'pdf') {
            return $this->exportService->downloadPdf("laporan_{$type}", $title, $meta, $headers, $rows);
        }

        return $this->exportService->downloadExcel("laporan_{$type}", $title, $meta, $headers, $rows);
    }

    protected function buildReportTable(string $type, array $data): array
    {
        $rows = [];
        $no = 1;

        if ($type === 'current_stock') {
            $headers = ['No', 'SKU', 'Nama Produk', 'Kategori', 'Ukuran', 'Warna', 'Fisik', 'Reservasi', 'Tersedia', 'HPP (Rp)', 'Nilai HPP (Rp)', 'Harga Jual (Rp)', 'Nilai Jual (Rp)'];
            foreach ($data['items'] as $item) {
                $rows[] = [
                    $no++,
                    $item->sku,
                    $item->product->name ?? '-',
                    $item->product->category->name ?? '-',
                    $item->size,
                    $item->color,
                    $item->physical_stock,
                    $item->reserved_stock,
                    $item->available_stock,
                    (float) $item->cost_price,
                    $item->physical_stock * (float) $item->cost_price,
                    (float) $item->price,
                    $item->physical_stock * (float) $item->price,
                ];
            }
            return [$headers, $rows];
        }

        if ($type === 'sales') {
            $headers = ['No', 'Nomor Pesanan', 'Tanggal', 'Pelanggan', 'Telepon', 'SKU', 'Subtotal (Rp)', 'Ongkir (Rp)', 'Total (Rp)', 'Pembayaran', 'Status Pemenuhan'];
            foreach ($data['items'] as $order) {
                $rows[] = [
                    $no++,
                    $order->order_number,
                    $order->created_at ? $order->created_at->format('d/m/Y H:i') : '-',
                    $order->customer_name,
                    $order->customer_phone,
                    $order->items->pluck('sku')->implode(', '),
                    (float) $order->subtotal,
                    (float) $order->shipping_cost,
                    (float) $order->total_amount,
                    $order->payment_status_label,
                    $order->fulfillment_status_label,
                ];
            }
            return [$headers, $rows];
        }

        if ($type === 'stock_in' || $type === 'stock_out') {
            $headers = ['No', 'Nomor Mutasi', 'Tanggal', 'Tipe', 'SKU', 'Produk', 'Lokasi/Rak', 'Qty', 'HPP (Rp)', 'Nilai (Rp)', 'Petugas', 'Keterangan'];
            foreach ($data['items'] as $m) {
                $rows[] = [
                    $no++,
                    $m->movement_number,
                    $m->created_at ? $m->created_at->format('d/m/Y H:i') : '-',
                    $m->type_label,
                    $m->productVariant->sku ?? '-',
                    $m->productVariant->product->name ?? '-',
                    ($m->warehouse->name ?? '-') . ($m->location ? " / {$m->location->code}" : ''),
                    $m->quantity,
                    (float) $m->cost_price_at_moment,
                    abs($m->quantity) * (float) $m->cost_price_at_moment,
                    $m->user->name ?? 'Sistem',
                    $m->notes ?? '-',
                ];
            }
            return [$headers, $rows];
        }

        if ($type === 'stock_opname') {
            $headers = ['No', 'Nomor Sesi', 'Tanggal', 'Lokasi / Rak', 'Judul Sesi', 'Status', 'SKU Dicek', 'Selisih Unit', 'Nilai Selisih (Rp)', 'Petugas'];
            foreach ($data['items'] as $s) {
                $rows[] = [
                    $no++,
                    $s->session_number,
                    $s->session_date ? Carbon::parse($s->session_date)->format('d/m/Y') : '-',
                    ($s->warehouse->name ?? '-') . ($s->location ? " / {$s->location->code}" : ''),
                    $s->title,
                    $s->status_label,
                    $s->total_items_checked,
                    $s->total_discrepancy_units,
                    (float) $s->total_discrepancy_value,
                    $s->creator->name ?? '-',
                ];
            }
            return [$headers, $rows];
        }

        if ($type === 'stock_adjustments') {
            $headers = ['No', 'Nomor Penyesuaian', 'Tanggal', 'Lokasi', 'Sesi Opname', 'Alasan', 'Selisih Unit', 'Nilai Selisih (Rp)', 'Disetujui Oleh'];
            foreach ($data['items'] as $a) {
                $rows[] = [
                    $no++,
                    $a->adjustment_number,
                    $a->adjustment_date ? Carbon::parse($a->adjustment_date)->format('d/m/Y') : '-',
                    $a->warehouse->name ?? '-',
                    $a->session->session_number ?? '-',
                    $a->reason,
                    $a->total_variance_units,
                    (float) $a->total_variance_value,
                    $a->approver->name ?? '-',
                ];
            }
            return [$headers, $rows];
        }

        // payments
        $headers = ['No', 'Nomor Pesanan', 'Midtrans TRX ID', 'Tipe', 'Saluran', 'Nominal (Rp)', 'Status', 'Waktu'];
        foreach ($data['items'] as $p) {
            $rows[] = [
                $no++,
                $p->order->order_number ?? '-',
                $p->midtrans_transaction_id ?? '-',
                $p->payment_type ?? '-',
                $p->payment_channel_display,
                (float) $p->gross_amount,
                $p->transaction_status,
                $p->transaction_time ? Carbon::parse($p->transaction_time)->format('d/m/Y H:i') : '-',
            ];
        }
        return [$headers, $rows];
    }
}
