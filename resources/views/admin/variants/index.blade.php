@extends('layouts.admin')

@section('page_title', 'Manajemen Variasi & SKU')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Daftar Variasi SKU & Saldo Stok</h4>
        <p class="text-muted small mb-0">Pemantauan inventaris terperinci per SKU, stok fisik, stok reservasi checkout, dan stok tersedia.</p>
    </div>
</div>

<!-- Filters Card -->
<div class="bg-white rounded-4 border shadow-sm p-3 mb-4">
    <form action="{{ route('admin.variants.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari SKU, nama produk, ukuran, atau warna...">
            </div>
        </div>

        <div class="col-md-4">
            <select name="stock_status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Kondisi Stok</option>
                <option value="low" {{ request('stock_status') === 'low' ? 'selected' : '' }}>Stok Menipis (&le; Threshold)</option>
                <option value="out" {{ request('stock_status') === 'out' ? 'selected' : '' }}>Stok Habis (0 pcs)</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-vow w-100">Filter</button>
            <a href="{{ route('admin.variants.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Variants Table -->
<div class="bg-white rounded-4 border shadow-sm p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-muted small text-uppercase">
                <tr>
                    <th>SKU</th>
                    <th>Produk Induk</th>
                    <th>Ukuran</th>
                    <th>Warna</th>
                    <th class="text-center">Stok Fisik</th>
                    <th class="text-center">Reservasi</th>
                    <th class="text-center">Tersedia</th>
                    <th class="text-center">Batas Alert</th>
                    <th>Harga Jual</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($variants as $variant)
                    <tr>
                        <td class="font-monospace fw-bold small text-dark">{{ $variant->sku }}</td>
                        <td>
                            <div class="fw-semibold small text-truncate" style="max-width: 200px;">
                                <a href="{{ route('admin.products.edit', $variant->product) }}" class="text-dark text-decoration-none">
                                    {{ $variant->product->name ?? '-' }}
                                </a>
                            </div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $variant->product->category->name ?? '-' }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ $variant->size }}</span></td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                <span class="color-swatch-dot" style="background-color: {{ $variant->color_code ?? '#ccc' }}; width: 14px; height: 14px;"></span>
                                <span class="small">{{ $variant->color }}</span>
                            </div>
                        </td>
                        <td class="text-center fw-bold">{{ $variant->physical_stock }}</td>
                        <td class="text-center">
                            @if($variant->reserved_stock > 0)
                                <span class="badge bg-warning text-dark">{{ $variant->reserved_stock }}</span>
                            @else
                                <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($variant->available_stock <= 0)
                                <span class="badge bg-danger">Habis</span>
                            @elseif($variant->isLowStock())
                                <span class="badge bg-warning text-dark">{{ $variant->available_stock }}</span>
                            @else
                                <span class="badge bg-success">{{ $variant->available_stock }}</span>
                            @endif
                        </td>
                        <td class="text-center text-muted small">{{ $variant->min_stock_threshold }}</td>
                        <td class="fw-semibold small">Rp {{ number_format($variant->price, 0, ',', '.') }}</td>
                        <td>
                            @if($variant->is_active)
                                <span class="badge bg-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary">Non-Aktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('admin.inventory.stock_in') }}?variant_id={{ $variant->id }}" class="btn btn-outline-success" title="Tambah Stok Masuk">
                                    <i class="bi bi-plus-lg"></i>
                                </a>
                                <a href="{{ route('admin.products.edit', $variant->product) }}" class="btn btn-outline-secondary" title="Kelola di Produk">
                                    <i class="bi bi-pencil"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center text-muted py-5">
                            Belum ada variasi SKU yang cocok dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $variants->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
