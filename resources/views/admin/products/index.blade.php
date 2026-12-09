@extends('layouts.admin')

@section('page_title', 'Katalog Produk & Variasi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Produk Pakaian Anak</h4>
        <p class="text-muted small mb-0">Kelola master data produk, harga jual, harga pokok (HPP), dan variasi SKU.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-folder2-open me-1" aria-hidden="true"></i> Kelola Kategori
        </a>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary-vow btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Produk Baru
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="bg-white rounded-4 border shadow-sm p-3 mb-4">
    <form action="{{ route('admin.products.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau kode produk...">
            </div>
        </div>

        <div class="col-md-3">
            <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Hanya Aktif</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Hanya Non-Aktif</option>
            </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-vow w-100">Filter</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Products Table -->
<div class="bg-white rounded-4 border shadow-sm p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-muted small text-uppercase">
                <tr>
                    <th>Foto</th>
                    <th>Kode</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga Jual (Rp)</th>
                    <th>Harga Pokok (HPP)</th>
                    <th>Variasi SKU</th>
                    <th>Total Fisik</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" class="rounded-3 border" style="width: 48px; height: 48px; object-fit: cover;">
                        </td>
                        <td class="font-monospace fw-bold small text-dark">{{ $product->code }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $product->name }}</div>
                            <div class="d-flex gap-1 mt-1">
                                @if($product->is_new_arrival)
                                    <span class="badge badge-vow-pink" style="font-size: 0.65rem;">New</span>
                                @endif
                                @if($product->is_best_seller)
                                    <span class="badge badge-vow-sage" style="font-size: 0.65rem;">Best Seller</span>
                                @endif
                            </div>
                        </td>
                        <td class="small">{{ $product->category->name ?? '-' }}</td>
                        <td class="fw-bold" style="color: var(--iv-sage-dark);">
                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                        </td>
                        <td class="small text-muted">
                            Rp {{ number_format($product->cost_price, 0, ',', '.') }}
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $product->variants->count() }} SKU
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $product->total_physical_stock > 0 ? 'bg-success' : 'bg-danger' }}">
                                {{ $product->total_physical_stock }} unit
                            </span>
                        </td>
                        <td>
                            @if($product->is_active)
                                <span class="badge bg-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary">Non-Aktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline-secondary" title="Edit Produk">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="{{ route('shop.show', $product->slug) }}" target="_blank" class="btn btn-outline-secondary" title="Lihat di Toko">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST" data-confirm-message="Arsipkan produk {{ $product->name }}? Histori transaksi tetap aman tersimpan." data-confirm-label="Ya, Hapus" data-confirm-variant="btn-danger" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger" title="Arsipkan / Hapus Produk" aria-label="Arsipkan produk {{ $product->name }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-5">
                            Belum ada data produk yang sesuai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
