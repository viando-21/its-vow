<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use App\Services\ExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService,
        protected ExportService $exportService
    ) {}

    public function velocity(Request $request)
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:7_days,30_days,90_days,custom'],
            'start_date' => ['required_if:period,custom', 'nullable', 'date'],
            'end_date' => ['required_if:period,custom', 'nullable', 'date', 'after_or_equal:start_date'],
            'fast_min' => ['nullable', 'integer', 'min:1'],
            'slow_max' => ['nullable', 'integer', 'min:1'],
            'export' => ['nullable', 'in:pdf,excel,xlsx'],
        ], [
            'period.in' => 'Periode analisis tidak valid.',
            'start_date.required_if' => 'Tanggal awal wajib diisi untuk periode kustom.',
            'end_date.required_if' => 'Tanggal akhir wajib diisi untuk periode kustom.',
            'end_date.after_or_equal' => 'Tanggal awal tidak boleh melebihi tanggal akhir.',
            'export.in' => 'Format ekspor hanya mendukung PDF atau Excel.',
        ]);

        $periodType = $validated['period'] ?? '30_days';

        $endDate = Carbon::today();
        $startDate = match($periodType) {
            '7_days' => Carbon::today()->subDays(6),
            '30_days' => Carbon::today()->subDays(29),
            '90_days' => Carbon::today()->subDays(89),
            'custom' => !empty($validated['start_date']) ? Carbon::parse($validated['start_date']) : Carbon::today()->subDays(29),
            default => Carbon::today()->subDays(29),
        };

        if ($periodType === 'custom' && !empty($validated['end_date'])) {
            $endDate = Carbon::parse($validated['end_date']);
        }

        $fastMin = (int) ($validated['fast_min'] ?? 10);
        $slowMax = (int) ($validated['slow_max'] ?? 9);

        $analysis = $this->analyticsService->getVelocityAnalysis(
            startDate: $startDate,
            endDate: $endDate,
            fastMovingMin: $fastMin,
            slowMovingMax: $slowMax
        );

        if (!empty($validated['export'])) {
            $headers = [
                'Klasifikasi', 'SKU', 'Nama Produk', 'Kategori', 'Ukuran', 'Warna',
                'Stok Fisik', 'Stok Tersedia', 'HPP (Rp)', 'Harga Jual (Rp)',
                'Unit Keluar/Terjual', 'Total Penjualan (Rp)', 'Laba Kotor (Rp)', 'Aktivitas Terakhir',
            ];
            $rows = [];
            foreach ([
                'Fast-Moving' => $analysis['fast_moving'],
                'Slow-Moving' => $analysis['slow_moving'],
                'Non-Moving' => $analysis['non_moving'],
            ] as $catName => $items) {
                foreach ($items as $item) {
                    $rows[] = [
                        $catName,
                        $item['sku'],
                        $item['product_name'],
                        $item['category_name'],
                        $item['size'],
                        $item['color'],
                        $item['current_physical_stock'],
                        $item['current_available_stock'],
                        (float) $item['cost_price'],
                        (float) $item['selling_price'],
                        $item['units_sold'],
                        (float) $item['total_revenue'],
                        (float) $item['gross_profit'],
                        $item['last_sold_at'] ?? 'Belum ada',
                    ];
                }
            }

            if (empty($rows)) {
                return back()->with('error', 'Tidak ada data analisis untuk diekspor.');
            }

            $meta = [
                "Periode: {$analysis['period']['start']} s/d {$analysis['period']['end']}",
                "Fast-Moving >= {$analysis['thresholds']['fast_min']} unit | Slow-Moving 1-{$analysis['thresholds']['slow_max']} unit",
            ];

            try {
                if ($validated['export'] === 'pdf') {
                    return $this->exportService->downloadPdf(
                        'analisis_fast_slow_moving',
                        "ANALISIS FAST & SLOW MOVING SKU - IT'S VOW",
                        $meta,
                        $headers,
                        $rows
                    );
                }

                return $this->exportService->downloadExcel(
                    'analisis_fast_slow_moving',
                    "ANALISIS FAST & SLOW MOVING SKU - IT'S VOW",
                    $meta,
                    $headers,
                    $rows
                );
            } catch (\Throwable $e) {
                return back()->with('error', 'Gagal membuat dokumen analisis: ' . $e->getMessage());
            }
        }

        return view('admin.analytics.velocity', compact('analysis', 'periodType', 'startDate', 'endDate', 'fastMin', 'slowMax'));
    }
}
