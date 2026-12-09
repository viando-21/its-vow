@extends('layouts.admin')

@section('page_title', 'Edit Produk: ' . $product->name)

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1">Edit Produk: {{ $product->name }}</h4>
        <p class="text-muted small mb-0">Kode: <span class="font-monospace fw-bold">{{ $product->code }}</span> | Kategori: {{ $product->category->name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('shop.show', $product->slug) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-eye me-1"></i> Preview Toko
        </a>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Edit Form & Photo Manager -->
    <div class="col-lg-7">
        <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Informasi Produk Induk</h5>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Kode Produk</label>
                        <input type="text" name="code" value="{{ old('code', $product->code) }}" class="form-control font-monospace text-uppercase" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Nama Produk (Maks. 100 karakter)</label>
                        <input type="text" name="name" maxlength="100" value="{{ old('name', $product->name) }}" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Kategori</label>
                        <select name="category_id" class="form-select" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Harga Jual (Rp)</label>
                        <input type="number" name="base_price" value="{{ old('base_price', (int) $product->base_price) }}" min="1" step="1" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Harga Pokok (HPP)</label>
                        <input type="number" name="cost_price" value="{{ old('cost_price', (int) $product->cost_price) }}" min="1" step="1" class="form-control" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">Deskripsi Produk</label>
                        <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description) }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">Panduan Bahan & Perawatan</label>
                        <textarea name="material_care" rows="2" class="form-control">{{ old('material_care', $product->material_care) }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">Unggah Foto Tambahan</label>
                        <input type="file" name="images[]" multiple class="form-control" accept="image/*">
                    </div>

                    <div class="col-12 pt-2 border-top">
                        <div class="d-flex flex-wrap gap-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeCheck" {{ old('is_active', $product->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-bold" for="activeCheck">Aktif Dijual</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_new_arrival" value="1" id="newCheck" {{ old('is_new_arrival', $product->is_new_arrival) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-bold" for="newCheck">Label New Arrival</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_best_seller" value="1" id="bestCheck" {{ old('is_best_seller', $product->is_best_seller) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-bold" for="bestCheck">Label Best Seller</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-primary-vow px-4">
                            Simpan Perubahan Produk
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- Product Photo Gallery Management -->
        <div class="bg-white rounded-4 border shadow-sm p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Galeri Foto Produk</h5>
            <div class="row g-3">
                @forelse($product->images as $img)
                    <div class="col-sm-4 col-6">
                        <div class="border rounded-3 p-2 text-center position-relative h-100 bg-light">
                            <img src="{{ $img->url }}" class="img-fluid rounded mb-2" style="height: 120px; object-fit: cover; width: 100%;">
                            <div class="d-flex justify-content-between align-items-center">
                                @if($img->is_primary)
                                    <span class="badge bg-success">Foto Utama</span>
                                @else
                                    <form action="{{ route('admin.products.images.primary', $img) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary py-0" style="font-size: 0.7rem;">Jadikan Utama</button>
                                    </form>
                                @endif

                                <form action="{{ route('admin.products.images.delete', $img) }}" method="POST" data-confirm-message="Hapus foto produk ini?" data-confirm-label="Ya, Hapus" data-confirm-variant="btn-danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger py-0 px-1" title="Hapus Foto" aria-label="Hapus foto produk">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-muted small py-3">Belum ada foto yang diunggah. Placeholder default sedang digunakan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right: SKU Variants Management -->
    <div class="col-lg-5">
        <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <div>
                    <h5 class="fw-bold mb-0">Variasi SKU Produk</h5>
                    <div class="small text-muted">Total Fisik: <strong>{{ $product->total_physical_stock }} pcs</strong></div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#addVariantModal">
                    <i class="bi bi-plus-lg me-1"></i> Tambah SKU
                </button>
            </div>

            <div class="d-flex flex-column gap-3">
                @foreach($product->variants as $variant)
                    <div class="p-3 bg-light rounded-3 border">
                        <form action="{{ route('admin.variants.update', $variant) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-dark font-monospace">{{ $variant->sku }}</span>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge {{ $variant->isLowStock() ? 'bg-danger' : 'bg-success' }}">
                                        Fisik: {{ $variant->physical_stock }} (Tersedia: {{ $variant->available_stock }})
                                    </span>
                                </div>
                            </div>

                            <div class="row g-2 mb-2">
                                <div class="col-4">
                                    <label class="form-label small text-muted mb-0">Ukuran</label>
                                    <input type="text" name="size" value="{{ $variant->size }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small text-muted mb-0">Warna</label>
                                    <input type="text" name="color" value="{{ $variant->color }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small text-muted mb-0">Min. Alert</label>
                                    <input type="number" name="min_stock_threshold" value="{{ $variant->min_stock_threshold }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-8">
                                    <label class="form-label small text-muted mb-0">SKU Unik</label>
                                    <input type="text" name="sku" value="{{ $variant->sku }}" class="form-control form-control-sm font-monospace text-uppercase" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small text-muted mb-0">Swatch</label>
                                    <input type="color" name="color_code" value="{{ $variant->color_code ?? '#CCCCCC' }}" class="form-control form-control-sm form-control-color w-100">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="vActive_{{ $variant->id }}" {{ $variant->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="vActive_{{ $variant->id }}">Aktif</label>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                        Simpan SKU
                                    </button>
                                </div>
                            </div>
                        </form>
                        <form action="{{ route('admin.variants.destroy', $variant) }}" method="POST" class="mt-2 text-end" data-confirm-message="Hapus varian {{ $variant->sku }}? Hanya varian tanpa riwayat stok/pesanan yang dapat dihapus." data-confirm-label="Ya, Hapus" data-confirm-variant="btn-danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger py-0 px-2" style="font-size: 0.72rem;">
                                <i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus Varian
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Varian Baru -->
<div class="modal fade" id="addVariantModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0">
            <form action="{{ route('admin.variants.store', $product) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Tambah Varian SKU Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kode SKU Unik <span class="text-danger">*</span></label>
                        <input type="text" name="sku" class="form-control font-monospace text-uppercase" placeholder="{{ $product->code }}-XL-SGE" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Ukuran (Size) <span class="text-danger">*</span></label>
                            <input type="text" name="size" class="form-control" placeholder="Contoh: XL (7-8 thn)" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Warna (Color) <span class="text-danger">*</span></label>
                            <input type="text" name="color" class="form-control" placeholder="Contoh: Warm Beige" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Swatch Warna</label>
                            <input type="color" name="color_code" value="#EDE4D8" class="form-control form-control-color w-100">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Batas Stok Menipis</label>
                            <input type="number" name="min_stock_threshold" value="5" min="0" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Stok Awal Fisik (Toko)</label>
                        <input type="number" name="initial_stock" value="10" min="0" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-vow btn-sm">Tambahkan ke Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
