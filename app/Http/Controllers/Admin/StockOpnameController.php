<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameSession;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Services\ExportService;
use App\Services\StockOpnameService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StockOpnameController extends Controller
{
    public function __construct(
        protected StockOpnameService $stockOpnameService,
        protected ExportService $exportService
    ) {}

    public function index(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->get();
        $locations = WarehouseLocation::where('is_active', true)->orderBy('code')->get();

        $query = StockOpnameSession::with(['warehouse', 'location', 'creator', 'completedByUser', 'adjustedByUser'])
            ->withCount('items');

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('session_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($locationId = $request->input('warehouse_location_id')) {
            $query->where('warehouse_location_id', $locationId);
        }

        if ($warehouseId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }

        $sessions = $query->latest()->paginate(15)->withQueryString();

        return view('admin.stock_opname.index', compact('sessions', 'warehouses', 'locations'));
    }

    public function create()
    {
        $warehouses = Warehouse::with('locations')->where('is_active', true)->orderBy('id')->get();
        $store = $warehouses->first();
        $locations = WarehouseLocation::where('is_active', true)->orderBy('code')->get();
        $categories = Category::where('is_active', true)->with('products.variants')->get();

        return view('admin.stock_opname.create', compact('warehouses', 'store', 'locations', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'warehouse_location_id' => [
                'required',
                'exists:warehouse_locations,id',
                Rule::when($request->filled('warehouse_id'), [
                    Rule::exists('warehouse_locations', 'id')->where('warehouse_id', $request->input('warehouse_id')),
                ]),
            ],
            'session_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
            'scope' => ['required', 'in:all,selected'],
            'variant_ids' => ['nullable', 'array'],
            'variant_ids.*' => ['exists:product_variants,id'],
        ], [
            'warehouse_location_id.required' => 'Rak penyimpanan toko wajib dipilih saat membuat sesi stock opname.',
            'warehouse_location_id.exists' => 'Rak penyimpanan toko tidak valid.',
            'session_date.required' => 'Tanggal pemeriksaan wajib diisi.',
            'title.required' => 'Judul / nama sesi stock opname wajib diisi.',
            'title.max' => 'Judul sesi maksimal 100 karakter.',
            'notes.max' => 'Catatan sesi maksimal 255 karakter.',
        ]);

        $location = WarehouseLocation::findOrFail($validated['warehouse_location_id']);
        $warehouse = !empty($validated['warehouse_id'])
            ? Warehouse::findOrFail($validated['warehouse_id'])
            : $location->warehouse;
        $variantIds = ($validated['scope'] === 'selected') ? ($validated['variant_ids'] ?? []) : null;

        $session = $this->stockOpnameService->createSession(
            warehouse: $warehouse,
            title: $validated['title'],
            sessionDate: $validated['session_date'],
            notes: $validated['notes'] ?? null,
            creator: Auth::user(),
            variantIds: $variantIds,
            location: $location
        );

        return redirect()->route('admin.stock_opname.worksheet', $session)
            ->with('success', "Sesi Stock Opname #{$session->session_number} (Rak {$location->code}) berhasil dibuat. Silakan mulai input hasil hitung fisik.");
    }

    public function worksheet(StockOpnameSession $session, Request $request)
    {
        $session->load(['warehouse', 'creator', 'completedByUser', 'adjustedByUser', 'adjustment']);

        $query = $session->items()->with(['productVariant.product.category', 'location']);

        if ($search = $request->input('q')) {
            $query->whereHas('productVariant', function ($v) use ($search) {
                $v->where('sku', 'like', "%{$search}%")
                  ->orWhere('size', 'like', "%{$search}%")
                  ->orWhere('color', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($p) use ($search) {
                      $p->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        if ($filterStatus = $request->input('diff_status')) {
            if ($filterStatus === 'surplus') {
                $query->where('difference_units', '>', 0);
            } elseif ($filterStatus === 'deficit') {
                $query->where('difference_units', '<', 0);
            } elseif ($filterStatus === 'match') {
                $query->whereNotNull('physical_count')->where('difference_units', 0);
            } elseif ($filterStatus === 'uncounted') {
                $query->whereNull('physical_count');
            }
        }

        $items = $query->paginate(50)->withQueryString();

        // Calculate detailed breakdown metrics for badges
        $allItems = $session->items;
        $stats = [
            'total_sku' => $allItems->count(),
            'counted_sku' => $allItems->whereNotNull('physical_count')->count(),
            'uncounted_sku' => $allItems->whereNull('physical_count')->count(),
            'match_sku' => $allItems->whereNotNull('physical_count')->where('difference_units', 0)->count(),
            'surplus_sku' => $allItems->where('difference_units', '>', 0)->count(),
            'deficit_sku' => $allItems->where('difference_units', '<', 0)->count(),
            'total_surplus_units' => (int) $allItems->where('difference_units', '>', 0)->sum('difference_units'),
            'total_deficit_units' => (int) $allItems->where('difference_units', '<', 0)->sum('difference_units'),
            'total_surplus_value' => (float) $allItems->where('difference_value', '>', 0)->sum('difference_value'),
            'total_deficit_value' => (float) $allItems->where('difference_value', '<', 0)->sum('difference_value'),
            'total_discrepancy_units' => (int) $allItems->whereNotNull('physical_count')->sum('difference_units'),
            'net_discrepancy_value' => (float) $allItems->sum('difference_value'),
            'total_system_units' => (int) $allItems->sum('system_stock'),
            'total_physical_units' => (int) $allItems->whereNotNull('physical_count')->sum('physical_count'),
        ];

        return view('admin.stock_opname.worksheet', compact('session', 'items', 'stats'));
    }

    public function saveCounts(Request $request, StockOpnameSession $session)
    {
        if ($session->status === StockOpnameSession::STATUS_ADJUSTED) {
            return back()->with('error', 'Sesi ini sudah disesuaikan dan tidak dapat diubah lagi.');
        }

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.physical_count' => ['nullable', 'integer', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ], [
            'items.*.physical_count.integer' => 'Stok fisik harus berupa bilangan bulat (tanpa huruf, simbol, atau desimal).',
            'items.*.physical_count.min' => 'Stok fisik harus bernilai 0 atau lebih.',
            'items.*.notes.max' => 'Catatan temuan maksimal 255 karakter.',
        ]);

        try {
            $this->stockOpnameService->saveCounts($session, $validated['items']);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Hasil hitung fisik dan selisih berhasil disimpan.');
    }

    public function complete(StockOpnameSession $session)
    {
        if ($session->status === StockOpnameSession::STATUS_ADJUSTED) {
            return back()->with('error', 'Sesi ini sudah disesuaikan.');
        }

        try {
            $this->stockOpnameService->completeCount($session, Auth::user());
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.stock_opname.worksheet', $session)
            ->with('success', 'Sesi pemeriksaan fisik berhasil ditandai selesai (Completed). Anda dapat mereview dan menerapkan penyesuaian stok.');
    }

    public function adjust(Request $request, StockOpnameSession $session)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'reason.required' => 'Alasan penyesuaian stok wajib diisi.',
            'reason.min' => 'Alasan penyesuaian minimal 3 karakter.',
            'reason.max' => 'Alasan penyesuaian maksimal 255 karakter.',
        ]);

        try {
            $adjustment = $this->stockOpnameService->applyAdjustments(
                session: $session,
                reason: $validated['reason'],
                approver: Auth::user()
            );

            return redirect()->route('admin.stock_opname.worksheet', $session)
                ->with('success', "Penyesuaian stok berhasil diterapkan (Nomor: #{$adjustment->adjustment_number}). Seluruh selisih fisik telah dikoreksi ke saldo stok sistem.");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menerapkan penyesuaian: ' . $e->getMessage());
        }
    }

    public function printWorksheet(StockOpnameSession $session)
    {
        $session->load(['warehouse', 'creator', 'items.productVariant.product', 'items.location']);
        return view('admin.stock_opname.print_worksheet', compact('session'));
    }

    public function export(StockOpnameSession $session, Request $request)
    {
        $validated = $request->validate([
            'format' => ['nullable', 'in:pdf,excel,xlsx,print'],
        ], [
            'format.in' => 'Format ekspor hanya mendukung PDF atau Excel.',
        ]);

        $format = $validated['format'] ?? 'print';
        $session->load(['warehouse', 'location', 'items.productVariant.product', 'items.location']);

        if (in_array($format, ['pdf', 'excel', 'xlsx'], true)) {
            if ($session->items->isEmpty()) {
                return back()->with('error', 'Tidak ada data item stock opname untuk diekspor.');
            }

            $headers = [
                'No', 'SKU', 'Nama Produk', 'Ukuran', 'Warna', 'Rak',
                'Stok Sistem', 'Hitung Fisik', 'Selisih (Unit)', 'HPP (Rp)', 'Nilai Selisih (Rp)', 'Status', 'Catatan',
            ];

            $rows = [];
            $no = 1;
            foreach ($session->items as $item) {
                $variant = $item->productVariant;
                $statusText = match($item->discrepancy_status) {
                    'surplus' => 'Kelebihan (+)',
                    'deficit' => 'Kekurangan (-)',
                    'match' => 'Cocok (0)',
                    default => 'Belum Dihitung',
                };

                $rows[] = [
                    $no++,
                    $variant->sku ?? '-',
                    $variant->product->name ?? '-',
                    $variant->size ?? '-',
                    $variant->color ?? '-',
                    $item->location?->code ?? 'Default',
                    $item->system_stock,
                    $item->physical_count !== null ? $item->physical_count : 'Belum dihitung',
                    $item->difference_units,
                    (float) $item->cost_price,
                    (float) $item->difference_value,
                    $statusText,
                    $item->notes ?? '',
                ];
            }

            $meta = [
                "Nomor Sesi: {$session->session_number} | Status: {$session->status_label}",
                "Lokasi: {$session->warehouse->name}" . ($session->location ? " (Rak {$session->location->code})" : '') . " | Tanggal: {$session->session_date->format('d/m/Y')}",
            ];

            try {
                if ($format === 'pdf') {
                    return $this->exportService->downloadPdf(
                        "stock_opname_{$session->session_number}",
                        "LAPORAN HASIL STOCK OPNAME - IT'S VOW",
                        $meta,
                        $headers,
                        $rows
                    );
                }

                return $this->exportService->downloadExcel(
                    "stock_opname_{$session->session_number}",
                    "LAPORAN HASIL STOCK OPNAME - IT'S VOW",
                    $meta,
                    $headers,
                    $rows
                );
            } catch (\Throwable $e) {
                return back()->with('error', 'Gagal membuat dokumen ekspor: ' . $e->getMessage());
            }
        }

        return view('admin.stock_opname.print_report', compact('session'));
    }
}
