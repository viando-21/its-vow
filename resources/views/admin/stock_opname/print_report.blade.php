<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stock Opname | It's Vow</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #333; margin: 25px; }
        .header { border-bottom: 2px solid #2D312E; padding-bottom: 8px; margin-bottom: 16px; }
        .title { font-size: 16pt; font-weight: bold; color: #2D312E; }
        .subtitle { font-size: 10pt; color: #666; }
        .meta-box { margin-bottom: 15px; font-size: 9pt; background: #f8f8f5; padding: 10px; border-radius: 4px; }
        .meta-box strong { color: #2D312E; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #999; padding: 5px 6px; font-size: 8.5pt; }
        th { background: #EFEFEF; text-align: left; font-weight: bold; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-success { color: #198754; }
        .text-danger { color: #dc3545; }
        .text-muted { color: #888; }
        .fw-bold { font-weight: bold; }
        .summary-grid { display: flex; flex-wrap: wrap; gap: 12px; margin: 16px 0; }
        .summary-card { flex: 1; min-width: 140px; background: #f8f8f5; border: 1px solid #ddd; border-radius: 4px; padding: 10px; text-align: center; }
        .summary-card .value { font-size: 14pt; font-weight: bold; color: #2D312E; }
        .summary-card .label { font-size: 8pt; color: #666; margin-top: 3px; }
        .badge-surplus { background: #d1e7dd; color: #0f5132; padding: 2px 8px; border-radius: 3px; font-size: 8pt; }
        .badge-deficit { background: #f8d7da; color: #842029; padding: 2px 8px; border-radius: 3px; font-size: 8pt; }
        .badge-match { background: #e2e3e5; color: #41464b; padding: 2px 8px; border-radius: 3px; font-size: 8pt; }
        .badge-uncounted { background: #fff3cd; color: #664d03; padding: 2px 8px; border-radius: 3px; font-size: 8pt; }
        .footer { margin-top: 30px; font-size: 8pt; color: #888; border-top: 1px solid #ccc; padding-top: 8px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 10px; }
            .summary-grid { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 8px 18px; font-weight: bold; background: #0F6B66; color: white; border: none; border-radius: 6px; cursor: pointer;">
            Cetak / Simpan PDF
        </button>
        <button onclick="window.close()" style="padding: 8px 18px; margin-left: 8px; cursor: pointer;">Tutup</button>
    </div>

    <div class="header">
        <div class="title">IT'S VOW - LAPORAN STOCK OPNAME</div>
        <div class="subtitle">Brand Pakaian Anak Modern | Laporan Resmi Hasil Pemeriksaan Inventaris</div>
    </div>

    <div class="meta-box">
        <div><strong>Nomor Sesi:</strong> {{ $session->session_number }}</div>
        <div><strong>Judul:</strong> {{ $session->title }}</div>
        <div><strong>Lokasi Toko:</strong> {{ $session->warehouse->name ?? 'Toko Its Vow' }}{{ $session->location ? ' / Rak ' . $session->location->code : '' }}</div>
        <div><strong>Tanggal Pemeriksaan:</strong> {{ $session->session_date->format('d F Y') }}</div>
        <div><strong>Status:</strong> {{ $session->status_label }}</div>
        <div><strong>Dibuat oleh:</strong> {{ $session->creator->name ?? '-' }} pada {{ $session->created_at->format('d/m/Y H:i') }}</div>
        @if($session->completed_by)
            <div><strong>Diselesaikan oleh:</strong> {{ $session->completedByUser->name ?? '-' }} pada {{ $session->completed_at?->format('d/m/Y H:i') }}</div>
        @endif
        @if($session->adjusted_by)
            <div><strong>Disesuaikan oleh:</strong> {{ $session->adjustedByUser->name ?? '-' }} pada {{ $session->adjusted_at?->format('d/m/Y H:i') }}</div>
        @endif
        @if($session->notes)
            <div><strong>Catatan Sesi:</strong> {{ $session->notes }}</div>
        @endif
        <div><strong>Tanggal Dicetak:</strong> {{ date('d F Y, H:i') }} WIB</div>
    </div>

    {{-- Summary Cards --}}
    @php
        $items = $session->items;
        $countedItems = $items->whereNotNull('physical_count');
        $totalSku = $items->count();
        $countedSku = $countedItems->count();
        $matchSku = $countedItems->where('difference_units', 0)->count();
        $surplusSku = $items->where('difference_units', '>', 0)->count();
        $deficitSku = $items->where('difference_units', '<', 0)->count();
        $totalSystemUnits = $items->sum('system_stock');
        $totalPhysicalUnits = $countedItems->sum('physical_count');
        $totalSurplusValue = $items->where('difference_value', '>', 0)->sum('difference_value');
        $totalDeficitValue = $items->where('difference_value', '<', 0)->sum('difference_value');
        $netDiscrepancy = $items->sum('difference_value');
    @endphp

    <h3 style="font-size: 11pt; color: #2D312E; margin-bottom: 8px;">RINGKASAN HASIL PEMERIKSAAN</h3>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="value">{{ $totalSku }}</div>
            <div class="label">Total SKU</div>
        </div>
        <div class="summary-card">
            <div class="value">{{ $countedSku }}</div>
            <div class="label">SKU Dihitung</div>
        </div>
        <div class="summary-card">
            <div class="value">{{ $matchSku }}</div>
            <div class="label">SKU Cocok</div>
        </div>
        <div class="summary-card">
            <div class="value text-success">{{ $surplusSku }}</div>
            <div class="label">SKU Lebih (+)</div>
        </div>
        <div class="summary-card">
            <div class="value text-danger">{{ $deficitSku }}</div>
            <div class="label">SKU Kurang (-)</div>
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-card">
            <div class="value">{{ number_format($totalSystemUnits) }}</div>
            <div class="label">Total Unit Sistem</div>
        </div>
        <div class="summary-card">
            <div class="value">{{ number_format($totalPhysicalUnits) }}</div>
            <div class="label">Total Unit Fisik</div>
        </div>
        <div class="summary-card">
            <div class="value text-success">Rp {{ number_format($totalSurplusValue, 0, ',', '.') }}</div>
            <div class="label">Nilai Selisih Positif</div>
        </div>
        <div class="summary-card">
            <div class="value text-danger">Rp {{ number_format(abs($totalDeficitValue), 0, ',', '.') }}</div>
            <div class="label">Nilai Selisih Negatif</div>
        </div>
        <div class="summary-card">
            <div class="value" style="color: {{ $netDiscrepancy >= 0 ? '#198754' : '#dc3545' }}">Rp {{ number_format($netDiscrepancy, 0, ',', '.') }}</div>
            <div class="label">Selisih Bersih</div>
        </div>
    </div>

    <h3 style="font-size: 11pt; color: #2D312E; margin: 20px 0 8px 0;">DETAIL ITEM PEMERIKSAAN</h3>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th>SKU</th>
                <th>Nama Produk</th>
                <th class="text-center">Ukuran</th>
                <th class="text-center">Warna</th>
                <th>Lokasi</th>
                <th class="text-end">Stok Sistem</th>
                <th class="text-end">Hitung Fisik</th>
                <th class="text-end">Selisih</th>
                <th class="text-end">HPP/Unit</th>
                <th class="text-end">Nilai Selisih</th>
                <th class="text-center">Status</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($session->items as $idx => $item)
                @php
                    $variant = $item->productVariant;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $variant->sku ?? '-' }}</td>
                    <td>{{ $variant->product->name ?? '-' }}</td>
                    <td class="text-center">{{ $variant->size ?? '-' }}</td>
                    <td class="text-center">{{ $variant->color ?? '-' }}</td>
                    <td>{{ $item->location->name ?? 'Default' }}</td>
                    <td class="text-end">{{ $item->system_stock }}</td>
                    <td class="text-end">
                        @if($item->physical_count !== null)
                            {{ $item->physical_count }}
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-end fw-bold {{ $item->difference_units > 0 ? 'text-success' : ($item->difference_units < 0 ? 'text-danger' : '') }}">
                        @if($item->physical_count !== null)
                            {{ $item->difference_units > 0 ? '+' : '' }}{{ $item->difference_units }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-end">{{ number_format($item->cost_price, 0, ',', '.') }}</td>
                    <td class="text-end {{ $item->difference_value > 0 ? 'text-success' : ($item->difference_value < 0 ? 'text-danger' : '') }}">
                        @if($item->physical_count !== null)
                            Rp {{ number_format($item->difference_value, 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center">
                        @switch($item->discrepancy_status)
                            @case('surplus')
                                <span class="badge-surplus">Lebih (+)</span>
                                @break
                            @case('deficit')
                                <span class="badge-deficit">Kurang (-)</span>
                                @break
                            @case('match')
                                <span class="badge-match">Cocok</span>
                                @break
                            @default
                                <span class="badge-uncounted">Belum</span>
                        @endswitch
                    </td>
                    <td>{{ $item->notes ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Adjustment info if adjusted --}}
    @if($session->status === 'adjusted' && $session->adjustment)
        <h3 style="font-size: 11pt; color: #2D312E; margin: 25px 0 8px 0;">INFORMASI PENYESUAIAN STOK</h3>
        <div class="meta-box">
            <div><strong>Nomor Penyesuaian:</strong> {{ $session->adjustment->adjustment_number }}</div>
            <div><strong>Tanggal Penyesuaian:</strong> {{ $session->adjustment->adjustment_date }}</div>
            <div><strong>Alasan:</strong> {{ $session->adjustment->reason }}</div>
            <div><strong>Disetujui oleh:</strong> {{ $session->adjustedByUser->name ?? '-' }}</div>
            <div><strong>Total Selisih Unit:</strong> {{ $session->adjustment->total_variance_units }}</div>
            <div><strong>Total Nilai Selisih:</strong> Rp {{ number_format($session->adjustment->total_variance_value, 0, ',', '.') }}</div>
        </div>
    @endif

    <div class="footer">
        <div>Dokumen ini dicetak secara otomatis oleh Sistem It's Vow | Stock Opname & Online Store System.</div>
        <div>{{ date('d F Y, H:i:s') }} WIB | {{ $session->session_number }}</div>
    </div>
</body>
</html>
