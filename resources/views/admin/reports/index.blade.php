@extends('layouts.admin')

@section('page_title', 'Pusat Laporan & Ekspor')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Pusat Laporan Operasional & Persediaan</h2>
        <p class="text-muted small mb-0">Filter laporan berdasarkan periode, cetak langsung, atau ekspor ke PDF dan Excel.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('admin.reports.index', ['type' => $reportType, 'start_date' => $startDate, 'end_date' => $endDate, 'print' => 'true']) }}" target="_blank" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-printer" aria-hidden="true"></i>
            <span>Cetak Laporan</span>
        </a>
        <a href="{{ route('admin.reports.index', ['type' => $reportType, 'start_date' => $startDate, 'end_date' => $endDate, 'export' => 'pdf']) }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
            <span>Ekspor PDF</span>
        </a>
        <a href="{{ route('admin.reports.index', ['type' => $reportType, 'start_date' => $startDate, 'end_date' => $endDate, 'export' => 'excel']) }}" class="btn btn-primary-vow btn-sm">
            <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
            <span>Ekspor Excel</span>
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="surface-card p-4 mb-4">
    <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label for="reportTypeSelect" class="form-label small fw-bold">Jenis Laporan <span class="text-danger">*</span></label>
            <select id="reportTypeSelect" name="type" class="form-select form-select-sm" required onchange="this.form.submit()">
                <option value="current_stock" {{ $reportType === 'current_stock' ? 'selected' : '' }}>1. Laporan Stok Saat Ini & Nilai HPP</option>
                <option value="sales" {{ $reportType === 'sales' ? 'selected' : '' }}>2. Laporan Pesanan & Penjualan</option>
                <option value="stock_in" {{ $reportType === 'stock_in' ? 'selected' : '' }}>3. Laporan Mutasi Stok Masuk</option>
                <option value="stock_out" {{ $reportType === 'stock_out' ? 'selected' : '' }}>4. Laporan Mutasi Stok Keluar</option>
                <option value="stock_opname" {{ $reportType === 'stock_opname' ? 'selected' : '' }}>5. Laporan Stock Opname</option>
                <option value="stock_adjustments" {{ $reportType === 'stock_adjustments' ? 'selected' : '' }}>6. Laporan Riwayat Penyesuaian Stok</option>
                <option value="payments" {{ $reportType === 'payments' ? 'selected' : '' }}>7. Laporan Transaksi Midtrans</option>
            </select>
        </div>

        <div class="col-md-3">
            <label for="reportStartDate" class="form-label small fw-bold">Dari Tanggal <span class="text-danger">*</span></label>
            <input type="date" id="reportStartDate" name="start_date" value="{{ $startDate }}" class="form-control form-control-sm" required>
        </div>

        <div class="col-md-3">
            <label for="reportEndDate" class="form-label small fw-bold">Sampai Tanggal <span class="text-danger">*</span></label>
            <input type="date" id="reportEndDate" name="end_date" value="{{ $endDate }}" class="form-control form-control-sm" required>
        </div>

        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary-vow btn-sm w-100">Tampilkan</button>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-vow btn-sm" aria-label="Reset filter" title="Reset">
                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
            </a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
@if(isset($data['summary']))
    <div class="row g-3 mb-4">
        @if($reportType === 'current_stock')
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL UNIT FISIK</span>
                    <div class="h4 fw-bold my-1">{{ number_format($data['summary']['total_physical'], 0, ',', '.') }}</div>
                    <div class="small text-muted">Tersedia: {{ number_format($data['summary']['total_available'], 0, ',', '.') }} pcs</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL NILAI HPP</span>
                    <div class="h4 fw-bold my-1">Rp {{ number_format($data['summary']['total_cost_value'], 0, ',', '.') }}</div>
                    <div class="small text-muted">Modal persediaan</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">NILAI JUAL POTENSIAL</span>
                    <div class="h4 fw-bold my-1 text-success">Rp {{ number_format($data['summary']['total_sales_value'], 0, ',', '.') }}</div>
                    <div class="small text-muted">Harga retail</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">POTENSI MARGIN</span>
                    <div class="h4 fw-bold my-1" style="color: var(--iv-teal);">Rp {{ number_format($data['summary']['potential_gross_margin'], 0, ',', '.') }}</div>
                    <div class="small text-muted">Estimasi kotor</div>
                </div>
            </div>
        @elseif($reportType === 'sales')
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL PESANAN</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['total_orders'] }}</div>
                    <div class="small text-muted">Lunas: {{ $data['summary']['paid_orders'] }} ({{ $data['summary']['total_units_sold'] }} pcs)</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">PENDAPATAN LUNAS</span>
                    <div class="h4 fw-bold my-1">Rp {{ number_format($data['summary']['total_revenue'], 0, ',', '.') }}</div>
                    <div class="small text-muted">Termasuk ongkir</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL HPP TERJUAL</span>
                    <div class="h4 fw-bold my-1 text-danger">Rp {{ number_format($data['summary']['total_cogs'], 0, ',', '.') }}</div>
                    <div class="small text-muted">Beban pokok</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">LABA KOTOR</span>
                    <div class="h4 fw-bold my-1 text-success">+Rp {{ number_format($data['summary']['gross_margin'], 0, ',', '.') }}</div>
                    <div class="small text-success fw-semibold">{{ $data['summary']['margin_percentage'] }}% margin</div>
                </div>
            </div>
        @elseif($reportType === 'stock_opname')
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL SESI OPNAME</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['total_sessions'] }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">SKU DIPERIKSA</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['total_checked_sku'] }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">SELISIH UNIT BERSIH</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['net_discrepancy_units'] }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">NILAI SELISIH BERSIH</span>
                    <div class="h4 fw-bold my-1">Rp {{ number_format($data['summary']['net_discrepancy_value'], 0, ',', '.') }}</div>
                </div>
            </div>
        @elseif($reportType === 'stock_adjustments')
            <div class="col-md-4">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL PENYESUAIAN</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['total_adjustments'] }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">SELISIH UNIT BERSIH</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['net_variance_units'] }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">NILAI PENYESUAIAN</span>
                    <div class="h4 fw-bold my-1">Rp {{ number_format($data['summary']['net_variance_value'], 0, ',', '.') }}</div>
                </div>
            </div>
        @elseif($reportType === 'stock_in' || $reportType === 'stock_out')
            <div class="col-md-4">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL TRANSAKSI MUTASI</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['total_transactions'] }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL UNIT</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['total_units'] }} pcs</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">NILAI PERSEDIAAN (HPP)</span>
                    <div class="h4 fw-bold my-1">Rp {{ number_format($data['summary']['total_value'], 0, ',', '.') }}</div>
                </div>
            </div>
        @elseif($reportType === 'payments')
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">TOTAL TRANSAKSI</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['total_transactions'] }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">LUNAS (SETTLEMENT)</span>
                    <div class="h4 fw-bold my-1 text-success">{{ $data['summary']['settled_count'] }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">PENDING / GAGAL</span>
                    <div class="h4 fw-bold my-1">{{ $data['summary']['pending_count'] }} / {{ $data['summary']['failed_count'] }}</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="surface-card p-3 text-center">
                    <span class="text-muted small fw-bold">NOMINAL SETTLED</span>
                    <div class="h4 fw-bold my-1 text-success">Rp {{ number_format($data['summary']['settled_amount'], 0, ',', '.') }}</div>
                </div>
            </div>
        @endif
    </div>
@endif

<!-- Report Table -->
<div class="surface-card p-4">
    <div class="table-responsive">
        @if($reportType === 'current_stock')
            <table class="table table-hover align-middle mb-0">
                <thead class="text-muted small text-uppercase">
                    <tr>
                        <th>No</th>
                        <th>SKU</th>
                        <th>Nama Produk</th>
                        <th>Ukuran / Warna</th>
                        <th class="text-center">Fisik</th>
                        <th class="text-center">Reservasi</th>
                        <th class="text-center">Tersedia</th>
                        <th>HPP Modal</th>
                        <th>Total HPP</th>
                        <th>Harga Jual</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['items'] as $index => $item)
                        <tr>
                            <td class="text-muted small">{{ $index + 1 }}</td>
                            <td class="font-monospace fw-bold small">{{ $item->sku }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $item->product->name ?? '-' }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $item->product->category->name ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $item->size }}</span>
                                <span class="badge bg-light text-dark border">{{ $item->color }}</span>
                            </td>
                            <td class="text-center fw-bold">{{ $item->physical_stock }}</td>
                            <td class="text-center text-warning fw-bold">{{ $item->reserved_stock }}</td>
                            <td class="text-center text-success fw-bold">{{ $item->available_stock }}</td>
                            <td class="small">Rp {{ number_format($item->cost_price, 0, ',', '.') }}</td>
                            <td class="small fw-semibold">Rp {{ number_format($item->physical_stock * (float) $item->cost_price, 0, ',', '.') }}</td>
                            <td class="small fw-bold">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data stok produk saat ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($reportType === 'sales')
            <table class="table table-hover align-middle mb-0">
                <thead class="text-muted small text-uppercase">
                    <tr>
                        <th>No</th>
                        <th>Nomor Pesanan</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>SKU</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status Pemenuhan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['items'] as $index => $order)
                        <tr>
                            <td class="text-muted small">{{ $index + 1 }}</td>
                            <td class="font-monospace fw-bold small">#{{ $order->order_number }}</td>
                            <td class="small text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $order->customer_name }}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">{{ $order->customer_phone }}</div>
                            </td>
                            <td class="small">{{ $order->items->pluck('sku')->implode(', ') }}</td>
                            <td class="small fw-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $order->payment_status_badge_class }}">{{ $order->payment_status_label }}</span></td>
                            <td><span class="badge {{ $order->fulfillment_status_badge_class }}">{{ $order->fulfillment_status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data pesanan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($reportType === 'stock_in' || $reportType === 'stock_out')
            <table class="table table-hover align-middle mb-0">
                <thead class="text-muted small text-uppercase">
                    <tr>
                        <th>No</th>
                        <th>No. Mutasi</th>
                        <th>Tanggal</th>
                        <th>Tipe</th>
                        <th>SKU & Produk</th>
                        <th>Lokasi / Rak</th>
                        <th class="text-center">Qty</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['items'] as $index => $m)
                        <tr>
                            <td class="small text-muted">{{ $index + 1 }}</td>
                            <td class="font-monospace small fw-bold">{{ $m->movement_number }}</td>
                            <td class="small text-muted">{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                            <td><span class="badge {{ $m->type_badge_class }}">{{ $m->type_label }}</span></td>
                            <td class="small">
                                <div class="font-monospace fw-bold">{{ $m->productVariant->sku ?? '-' }}</div>
                                <div class="text-muted">{{ $m->productVariant->product->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $m->warehouse->name ?? '-' }}{{ $m->location ? ' / ' . $m->location->code : '' }}</td>
                            <td class="text-center fw-bold">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                            <td class="small text-muted">{{ $m->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data mutasi stok pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($reportType === 'stock_opname')
            <table class="table table-hover align-middle mb-0">
                <thead class="text-muted small text-uppercase">
                    <tr>
                        <th>No</th>
                        <th>Nomor Sesi</th>
                        <th>Tanggal</th>
                        <th>Lokasi / Rak</th>
                        <th>Judul</th>
                        <th>Status</th>
                        <th class="text-center">Selisih Unit</th>
                        <th>Nilai Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['items'] as $index => $s)
                        <tr>
                            <td class="small text-muted">{{ $index + 1 }}</td>
                            <td class="font-monospace small fw-bold">#{{ $s->session_number }}</td>
                            <td class="small">{{ $s->session_date->format('d/m/Y') }}</td>
                            <td class="small">{{ $s->warehouse->name ?? '-' }}{{ $s->location ? ' / ' . $s->location->code : '' }}</td>
                            <td class="small fw-semibold">{{ $s->title }}</td>
                            <td><span class="badge {{ $s->status_badge_class }}">{{ $s->status_label }}</span></td>
                            <td class="text-center fw-bold">{{ $s->total_discrepancy_units > 0 ? '+' : '' }}{{ $s->total_discrepancy_units }}</td>
                            <td class="small fw-bold">Rp {{ number_format($s->total_discrepancy_value, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada sesi stock opname pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($reportType === 'stock_adjustments')
            <table class="table table-hover align-middle mb-0">
                <thead class="text-muted small text-uppercase">
                    <tr>
                        <th>No</th>
                        <th>No. Penyesuaian</th>
                        <th>Tanggal</th>
                        <th>Sesi Opname</th>
                        <th>Alasan Penyesuaian</th>
                        <th class="text-center">Selisih Unit</th>
                        <th>Nilai Selisih</th>
                        <th>Disetujui Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['items'] as $index => $a)
                        <tr>
                            <td class="small text-muted">{{ $index + 1 }}</td>
                            <td class="font-monospace small fw-bold">{{ $a->adjustment_number }}</td>
                            <td class="small">{{ $a->adjustment_date?->format('d/m/Y') }}</td>
                            <td class="font-monospace small">{{ $a->session->session_number ?? '-' }}</td>
                            <td class="small">{{ $a->reason }}</td>
                            <td class="text-center fw-bold">{{ $a->total_variance_units > 0 ? '+' : '' }}{{ $a->total_variance_units }}</td>
                            <td class="small fw-bold">Rp {{ number_format($a->total_variance_value, 0, ',', '.') }}</td>
                            <td class="small text-muted">{{ $a->approver->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada riwayat penyesuaian stok pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($reportType === 'payments')
            <table class="table table-hover align-middle mb-0">
                <thead class="text-muted small text-uppercase">
                    <tr>
                        <th>No</th>
                        <th>No. Pesanan</th>
                        <th>Midtrans TRX ID</th>
                        <th>Saluran Pembayaran</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data['items'] as $index => $p)
                        <tr>
                            <td class="small text-muted">{{ $index + 1 }}</td>
                            <td class="font-monospace small fw-bold">#{{ $p->order->order_number ?? '-' }}</td>
                            <td class="font-monospace small">{{ $p->midtrans_transaction_id ?? '-' }}</td>
                            <td class="small">{{ $p->payment_channel_display }}</td>
                            <td class="small fw-bold">Rp {{ number_format($p->gross_amount, 0, ',', '.') }}</td>
                            <td><span class="badge bg-light text-dark border">{{ strtoupper($p->transaction_status) }}</span></td>
                            <td class="small text-muted">{{ $p->transaction_time ? $p->transaction_time->format('d/m/Y H:i') : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada transaksi pembayaran pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
