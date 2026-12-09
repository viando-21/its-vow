@extends('layouts.admin')

@section('page_title', 'Dashboard Operasional & Analisis Stok')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Ringkasan Operasional It's Vow</h2>
        <p class="text-muted small mb-0">Data stok rak, selisih stock opname, dan pesanan online secara real-time.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('admin.stock_opname.create') }}" class="btn btn-primary-vow btn-sm">
            <i class="bi bi-clipboard-plus" aria-hidden="true"></i>
            <span>Buat Sesi Stock Opname</span>
        </a>
        <a href="{{ route('admin.inventory.stock_in') }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i>
            <span>Input Stok Masuk</span>
        </a>
    </div>
</div>

<!-- KPI Summary -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div>
                <div class="text-muted small fw-bold">TOTAL STOK TERSEDIA</div>
                <div class="h3 fw-extrabold my-1" style="color: var(--iv-teal);">
                    {{ number_format($metrics['total_available_stock'], 0, ',', '.') }} <span class="fs-6 fw-normal text-muted">unit</span>
                </div>
                <div class="small text-muted">
                    Fisik: <strong class="text-dark">{{ number_format($metrics['total_physical_stock'], 0, ',', '.') }}</strong> | Reservasi: <strong>{{ number_format($metrics['total_reserved_stock'], 0, ',', '.') }}</strong>
                </div>
            </div>
            <div class="kpi-icon-box" style="background-color: var(--iv-teal-soft); color: var(--iv-teal);">
                <i class="bi bi-boxes" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div>
                <div class="text-muted small fw-bold">STOK MENIPIS / HABIS</div>
                <div class="h3 fw-extrabold my-1 text-danger">
                    {{ $metrics['low_stock_count'] }} <span class="fs-6 fw-normal text-muted">SKU menipis</span>
                </div>
                <div class="small text-muted">
                    Stok habis: <strong class="text-danger">{{ $metrics['out_of_stock_count'] }}</strong> SKU
                </div>
            </div>
            <div class="kpi-icon-box" style="background-color: #FEE2E2; color: #991B1B;">
                <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div>
                <div class="text-muted small fw-bold">PESANAN PERLU DIPROSES</div>
                <div class="h3 fw-extrabold my-1 text-dark">
                    {{ $ordersToProcess->count() }} <span class="fs-6 fw-normal text-muted">pesanan</span>
                </div>
                <div class="small text-muted">
                    Menunggu bayar: <strong>{{ $metrics['pending_payments_count'] }}</strong> | Lunas: <strong class="text-success">{{ $metrics['paid_orders_count'] }}</strong>
                </div>
            </div>
            <div class="kpi-icon-box" style="background-color: #FEF3C7; color: #92400E;">
                <i class="bi bi-box-seam" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div>
                <div class="text-muted small fw-bold">PENDAPATAN LUNAS</div>
                <div class="h4 fw-extrabold my-1 text-dark">
                    Rp {{ number_format($metrics['total_sales_revenue'], 0, ',', '.') }}
                </div>
                <div class="small text-muted">
                    Hari ini: <strong class="text-success">Rp {{ number_format($metrics['today_sales_revenue'], 0, ',', '.') }}</strong>
                </div>
            </div>
            <div class="kpi-icon-box" style="background-color: var(--iv-dusty-pink-light); color: #7D3B42;">
                <i class="bi bi-cash-stack" aria-hidden="true"></i>
            </div>
        </div>
    </div>
</div>

<!-- Operational Action Queues: Orders to Process + Top Discrepancies -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="surface-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h2 class="h6 fw-bold mb-0">Pesanan Perlu Diproses (Sudah Lunas)</h2>
                <a href="{{ route('admin.orders.index', ['payment_status' => 'paid']) }}" class="small text-decoration-none fw-semibold" style="color: var(--iv-teal);">
                    Kelola Pesanan
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="text-muted small text-uppercase">
                        <tr>
                            <th>No. Order</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ordersToProcess as $order)
                            <tr>
                                <td class="font-monospace small fw-bold">#{{ $order->order_number }}</td>
                                <td>
                                    <div class="small fw-semibold">{{ $order->customer_name }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $order->paid_at ? $order->paid_at->format('d/m H:i') : $order->created_at->format('d/m H:i') }}</div>
                                </td>
                                <td class="small fw-semibold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                                <td><span class="badge {{ $order->fulfillment_status_badge_class }}">{{ $order->fulfillment_status_label }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-vow">Proses</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4 small">Tidak ada pesanan lunas yang menunggu diproses.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="surface-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h2 class="h6 fw-bold mb-0">Produk dengan Selisih Stok Terbanyak</h2>
                <a href="{{ route('admin.stock_opname.index') }}" class="small text-decoration-none fw-semibold" style="color: var(--iv-teal);">
                    Riwayat Opname
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="text-muted small text-uppercase">
                        <tr>
                            <th>SKU & Produk</th>
                            <th>Sesi / Rak</th>
                            <th class="text-center">Selisih</th>
                            <th class="text-end">Nilai Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topDiscrepancies as $disc)
                            <tr>
                                <td>
                                    <div class="font-monospace small fw-bold">{{ $disc->productVariant->sku ?? '-' }}</div>
                                    <div class="small text-muted text-truncate" style="max-width: 170px;">{{ $disc->productVariant->product->name ?? '-' }}</div>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $disc->session->session_number ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $disc->location->code ?? 'Default' }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $disc->difference_units > 0 ? 'bg-success' : 'bg-danger' }}">
                                        {{ $disc->difference_units > 0 ? '+' : '' }}{{ $disc->difference_units }}
                                    </span>
                                </td>
                                <td class="text-end small fw-bold {{ $disc->difference_value >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $disc->difference_value >= 0 ? '+' : '-' }}Rp {{ number_format(abs($disc->difference_value), 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4 small">Belum ada selisih stok tercatat dari stock opname.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Low Stock Alert & Charts -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="surface-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h2 class="h6 fw-bold mb-0 text-danger">Peringatan Stok Menipis</h2>
                <a href="{{ route('admin.variants.index', ['stock_status' => 'low']) }}" class="small text-decoration-none fw-semibold" style="color: var(--iv-teal);">
                    Lihat Semua SKU
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="text-muted small text-uppercase">
                        <tr>
                            <th>SKU</th>
                            <th>Produk & Varian</th>
                            <th class="text-center">Fisik</th>
                            <th class="text-center">Tersedia</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStockVariants as $v)
                            <tr>
                                <td class="font-monospace small fw-bold">{{ $v->sku }}</td>
                                <td>
                                    <div class="fw-semibold small text-truncate" style="max-width: 170px;">{{ $v->product->name ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $v->size }} / {{ $v->color }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $v->physical_stock <= 0 ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $v->physical_stock }}</span>
                                </td>
                                <td class="text-center fw-bold">{{ $v->available_stock }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.inventory.stock_in') }}?variant_id={{ $v->id }}" class="btn btn-sm btn-outline-vow">+ Restock</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4 small">Semua stok berada di atas batas minimum.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="surface-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Tren Penjualan Lunas ({{ $days }} Hari Terakhir)</h2>
                    <div class="text-muted small">Berdasarkan transaksi Midtrans berstatus lunas</div>
                </div>
                <form action="{{ route('admin.dashboard') }}" method="GET">
                    <label for="chartDaysSelect" class="visually-hidden">Rentang hari grafik</label>
                    <select id="chartDaysSelect" name="chart_days" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="7" {{ $days == 7 ? 'selected' : '' }}>7 Hari</option>
                        <option value="14" {{ $days == 14 ? 'selected' : '' }}>14 Hari</option>
                        <option value="30" {{ $days == 30 ? 'selected' : '' }}>30 Hari</option>
                    </select>
                </form>
            </div>
            <div style="height: 240px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Stock Opname Sessions -->
<div class="surface-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <h2 class="h6 fw-bold mb-0">Sesi Stock Opname Terkini</h2>
        <a href="{{ route('admin.stock_opname.index') }}" class="small text-decoration-none fw-semibold" style="color: var(--iv-teal);">
            Semua Sesi Opname
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-muted small text-uppercase">
                <tr>
                    <th>Nomor Sesi</th>
                    <th>Judul Pemeriksaan</th>
                    <th>Lokasi / Rak</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Item Diperiksa</th>
                    <th>Selisih (Unit)</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentSessions as $sess)
                    <tr>
                        <td class="font-monospace fw-bold small">#{{ $sess->session_number }}</td>
                        <td class="fw-semibold small">{{ $sess->title }}</td>
                        <td class="small">{{ $sess->warehouse->name }}{{ $sess->location ? ' / ' . $sess->location->code : '' }}</td>
                        <td class="small">{{ $sess->session_date->format('d/m/Y') }}</td>
                        <td><span class="badge {{ $sess->status_badge_class }}">{{ $sess->status_label }}</span></td>
                        <td class="small">{{ $sess->total_items_checked }} SKU</td>
                        <td class="small">
                            @if($sess->total_discrepancy_units > 0)
                                <span class="badge bg-success">+{{ $sess->total_discrepancy_units }}</span>
                            @elseif($sess->total_discrepancy_units < 0)
                                <span class="badge bg-danger">{{ $sess->total_discrepancy_units }}</span>
                            @else
                                <span class="badge bg-secondary">0 (Cocok)</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.stock_opname.worksheet', $sess) }}" class="btn btn-sm btn-outline-vow">Lembar Hitung</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4 small">Belum ada sesi stock opname.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.addEventListener('DOMContentLoaded', () => {
        const salesLabels = @json($salesChartData['labels']);
        const salesRevenue = @json($salesChartData['revenue']);
        const canvas = document.getElementById('salesChart');
        if (!canvas || typeof Chart === 'undefined') return;

        new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: salesLabels,
                datasets: [{
                    label: 'Penjualan Lunas (Rp)',
                    data: salesRevenue,
                    borderColor: '#0F6B66',
                    backgroundColor: 'rgba(15, 107, 102, 0.08)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.25,
                    pointBackgroundColor: '#0F6B66',
                    pointRadius: 3,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => 'Rp ' + ctx.parsed.y.toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => {
                                if (value >= 1000000) return 'Rp ' + (value / 1000000) + ' Jt';
                                if (value >= 1000) return 'Rp ' + (value / 1000) + ' Rb';
                                return 'Rp ' + value;
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endpush
