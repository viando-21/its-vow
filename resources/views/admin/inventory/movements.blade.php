@extends('layouts.admin')

@section('page_title', 'Histori Mutasi Stok')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Audit Trail Mutasi Persediaan</h4>
        <p class="text-muted small mb-0">Catatan kronologis setiap perubahan unit stok (penerimaan, penjualan online, reservasi, dan koreksi opname).</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.inventory.stock_in') }}" class="btn btn-primary-vow btn-sm">
            <i class="bi bi-box-arrow-in-down me-1"></i> Input Stok Masuk
        </a>
        <a href="{{ route('admin.inventory.stock_out') }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-up me-1"></i> Input Stok Keluar
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="bg-white rounded-4 border shadow-sm p-3 mb-4">
    <form action="{{ route('admin.inventory.movements') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari No. Mutasi, SKU, Catatan...">
            </div>
        </div>

        <div class="col-md-3">
            <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Jenis Mutasi</option>
                <option value="initial" {{ request('type') === 'initial' ? 'selected' : '' }}>Stok Awal</option>
                <option value="stock_in" {{ request('type') === 'stock_in' ? 'selected' : '' }}>Stok Masuk</option>
                <option value="stock_out" {{ request('type') === 'stock_out' ? 'selected' : '' }}>Stok Keluar Manual</option>
                <option value="online_sale" {{ request('type') === 'online_sale' ? 'selected' : '' }}>Penjualan Online</option>
                <option value="stock_opname_correction" {{ request('type') === 'stock_opname_correction' ? 'selected' : '' }}>Koreksi Stock Opname</option>
                <option value="reservation" {{ request('type') === 'reservation' ? 'selected' : '' }}>Reservasi Checkout</option>
                <option value="release_reservation" {{ request('type') === 'release_reservation' ? 'selected' : '' }}>Pelepasan Reservasi</option>
            </select>
        </div>

        <div class="col-md-2">
            <select name="warehouse_location_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Rak Toko</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" {{ request('warehouse_location_id') == $loc->id ? 'selected' : '' }}>
                        [{{ $loc->code }}] {{ $loc->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control form-control-sm" placeholder="Dari Tanggal">
        </div>

        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-vow w-100">Filter</button>
            <a href="{{ route('admin.inventory.movements') }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Movements Table -->
<div class="bg-white rounded-4 border shadow-sm p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-muted small text-uppercase">
                <tr>
                    <th>Waktu & No. Mutasi</th>
                    <th>Jenis Mutasi</th>
                    <th>SKU & Produk</th>
                    <th>Rak Penyimpanan</th>
                    <th class="text-center">Perubahan</th>
                    <th class="text-center">Sebelum &rarr; Sesudah</th>
                    <th>Catatan & Referensi</th>
                    <th>Otorisator</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $m)
                    <tr>
                        <td>
                            <div class="font-monospace fw-bold small text-dark">{{ $m->movement_number }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $m->created_at->format('d/m/Y H:i') }} WIB</div>
                        </td>
                        <td>
                            <span class="badge {{ $m->type_badge_class }}">
                                {{ $m->type_label }}
                            </span>
                        </td>
                        <td>
                            <div class="font-monospace small fw-bold text-dark">{{ $m->productVariant->sku ?? '-' }}</div>
                            <div class="small text-muted text-truncate" style="max-width: 170px;">
                                {{ $m->productVariant->product->name ?? '-' }} ({{ $m->productVariant->size ?? '' }})
                            </div>
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $m->location->code ?? 'Rak Toko' }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $m->location->name ?? ($m->warehouse->name ?? 'Toko Its Vow') }}</div>
                        </td>
                        <td class="text-center">
                            @if($m->quantity > 0)
                                <span class="badge bg-success fs-6">+{{ $m->quantity }}</span>
                            @elseif($m->quantity < 0)
                                <span class="badge bg-danger fs-6">{{ $m->quantity }}</span>
                            @else
                                <span class="badge bg-secondary fs-6">0</span>
                            @endif
                        </td>
                        <td class="text-center small">
                            <span class="text-muted">{{ $m->stock_before }}</span> &rarr; <strong class="text-dark">{{ $m->stock_after }}</strong>
                        </td>
                        <td>
                            <div class="small text-dark">{{ $m->notes ?? '-' }}</div>
                            @if($m->reference_type && $m->reference_id)
                                <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.68rem;">
                                    Ref: {{ $m->reference_type }} #{{ $m->reference_id }}
                                </span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $m->user->name ?? 'System/Webhook' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            Belum ada histori pergerakan stok yang cocok dengan kriteria filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $movements->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
