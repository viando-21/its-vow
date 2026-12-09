@extends('layouts.admin')

@section('page_title', 'Stock Opname Persediaan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Pemeriksaan Fisik & Stock Opname</h4>
        <p class="text-muted small mb-0">Deteksi selisih persediaan fisik dengan saldo sistem dan terapkan penyesuaian stok berkala.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('admin.stock_opname.create') }}" class="btn btn-primary-vow btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Buat Sesi Stock Opname Baru
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="bg-white rounded-4 border shadow-sm p-3 mb-4">
    <form action="{{ route('admin.stock_opname.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nomor sesi atau judul pemeriksaan...">
            </div>
        </div>

        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status Sesi</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>Sedang Berjalan</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai Dihitung</option>
                <option value="adjusted" {{ request('status') === 'adjusted' ? 'selected' : '' }}>Telah Disesuaikan</option>
            </select>
        </div>

        <div class="col-md-3">
            <select name="warehouse_location_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rak Toko</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" {{ request('warehouse_location_id') == $loc->id ? 'selected' : '' }}>
                        [{{ $loc->code }}] {{ $loc->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-vow w-100">Filter</button>
            <a href="{{ route('admin.stock_opname.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Sessions Table -->
<div class="bg-white rounded-4 border shadow-sm p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-muted small text-uppercase">
                <tr>
                    <th>Nomor Sesi</th>
                    <th>Judul & Tanggal</th>
                    <th>Rak Toko</th>
                    <th>Status</th>
                    <th class="text-center">Item Dihitung</th>
                    <th class="text-center">Sistem vs Fisik</th>
                    <th>Selisih (Unit)</th>
                    <th>Nilai Selisih (Rp)</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessions as $session)
                    <tr>
                        <td class="font-monospace fw-bold small text-dark">
                            #{{ $session->session_number }}
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $session->title }}</div>
                            <div class="text-muted small">
                                <i class="bi bi-calendar3 me-1"></i>{{ $session->session_date->format('d F Y') }}
                                • Oleh: {{ $session->creator->name ?? 'Admin' }}
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $session->location ? '[' . $session->location->code . '] ' . $session->location->name : ($session->warehouse->name ?? 'Toko Its Vow') }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $session->status_badge_class }}">
                                {{ $session->status_label }}
                            </span>
                        </td>
                        <td class="text-center small">
                            <span class="fw-bold">{{ $session->total_items_checked }}</span> / {{ $session->items_count ?? $session->items->count() }} SKU
                        </td>
                        <td class="text-center small">
                            <span class="text-muted">{{ $session->total_system_stock }}</span> &rarr; <strong class="text-dark">{{ $session->total_physical_stock }}</strong>
                        </td>
                        <td>
                            @if($session->total_discrepancy_units > 0)
                                <span class="badge bg-success">+{{ $session->total_discrepancy_units }} (Lebih)</span>
                            @elseif($session->total_discrepancy_units < 0)
                                <span class="badge bg-danger">{{ $session->total_discrepancy_units }} (Kurang)</span>
                            @else
                                <span class="badge bg-secondary">0 (Cocok)</span>
                            @endif
                        </td>
                        <td>
                            @if($session->total_discrepancy_value > 0)
                                <span class="fw-bold text-success">+Rp {{ number_format($session->total_discrepancy_value, 0, ',', '.') }}</span>
                            @elseif($session->total_discrepancy_value < 0)
                                <span class="fw-bold text-danger">-Rp {{ number_format(abs($session->total_discrepancy_value), 0, ',', '.') }}</span>
                            @else
                                <span class="text-muted">Rp 0</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('admin.stock_opname.worksheet', $session) }}" class="btn btn-primary-vow py-1 px-2" title="Buka Lembar Hitung">
                                    <i class="bi bi-pencil-square me-1"></i> Lembar Hitung
                                </a>
                                <a href="{{ route('admin.stock_opname.print_worksheet', $session) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak Lembar Fisik">
                                    <i class="bi bi-printer"></i>
                                </a>
                                <a href="{{ route('admin.stock_opname.export', ['session' => $session, 'format' => 'pdf']) }}" class="btn btn-outline-secondary" title="Unduh PDF">
                                    <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                                </a>
                                <a href="{{ route('admin.stock_opname.export', ['session' => $session, 'format' => 'excel']) }}" class="btn btn-outline-secondary" title="Unduh Excel">
                                    <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            Belum ada sesi stock opname yang dibuat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $sessions->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
