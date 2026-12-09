@extends('layouts.admin')

@section('page_title', 'Tambah Produk & Varian Baru')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1">Tambah Produk & Konfigurasi Variasi</h4>
        <p class="text-muted small mb-0">Lengkapi informasi produk pakaian anak dan tentukan variasi ukuran serta warna.</p>
    </div>
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline-vow btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Katalog
    </a>
</div>

<form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" id="createProductForm">
    @csrf
    <div class="row g-4">
        <!-- Left: Product Basic Information -->
        <div class="col-lg-7">
            <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Informasi Produk Induk</h5>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Kode Produk <span class="text-danger">*</span></label>
                        <input type="text" name="code" value="{{ old('code') }}" class="form-control font-monospace text-uppercase" placeholder="IV-DRS-003" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Nama Produk (Maks. 100 karakter) <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="productNameInput" maxlength="100" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Blossom Ruffle Linen Dress" required>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0">Kategori Produk <span class="text-danger">*</span></label>
                            <a href="{{ route('admin.categories.index') }}" class="small text-decoration-none">+ Kelola Kategori</a>
                        </div>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Harga Jual (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="base_price" value="{{ old('base_price', 150000) }}" min="1" step="1" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Harga Pokok/HPP <span class="text-danger">*</span></label>
                        <input type="number" name="cost_price" value="{{ old('cost_price', 75000) }}" min="1" step="1" class="form-control" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">Deskripsi Produk</label>
                        <textarea name="description" rows="3" class="form-control" placeholder="Ceritakan keunggulan bahan dan siluet pakaian anak ini...">{{ old('description') }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">Panduan Bahan & Perawatan (Material & Care)</label>
                        <textarea name="material_care" rows="2" class="form-control" placeholder="Contoh: 100% French Linen. Cuci dengan air dingin...">{{ old('material_care') }}</textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-bold">Foto Produk</label>
                        <input type="file" name="images[]" multiple class="form-control" accept="image/*">
                        <div class="form-text small">Dapat memilih lebih dari satu foto (JPEG, PNG, WEBP max 2MB). Foto pertama menjadi foto utama.</div>
                    </div>

                    <div class="col-12 pt-2 border-top">
                        <div class="d-flex flex-wrap gap-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="activeCheck" checked>
                                <label class="form-check-label small fw-bold" for="activeCheck">Aktif Dijual</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_new_arrival" value="1" id="newCheck" checked>
                                <label class="form-check-label small fw-bold" for="newCheck">Label New Arrival</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_best_seller" value="1" id="bestCheck">
                                <label class="form-check-label small fw-bold" for="bestCheck">Label Best Seller</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Variant SKU Generator Table -->
        <div class="col-lg-5">
            <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h5 class="fw-bold mb-0">Variasi Produk & SKU</h5>
                    <button type="button" class="btn btn-sm btn-outline-success" id="addVariantRowBtn">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Varian
                    </button>
                </div>

                <p class="text-muted small mb-3">
                    Setiap kombinasi ukuran dan warna akan menghasilkan kode SKU unik tersendiri untuk pelacakan stock opname.
                </p>

                <div id="variantRowFeedback" class="alert alert-warning small py-2 d-none" role="alert"></div>

                <div id="variantsContainer" class="d-flex flex-column gap-3">
                    <!-- Variant Row Item Template Initialized below via JS -->
                </div>

                <div class="d-grid mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-primary-vow py-3 fs-6 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-check2-circle fs-5"></i>
                        <span class="fw-bold">Simpan Produk & Masukkan ke Inventaris</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    (function () {
        let variantIndex = 0;
        const form = document.getElementById('createProductForm');
        const container = document.getElementById('variantsContainer');
        const addBtn = document.getElementById('addVariantRowBtn');
        const feedbackEl = document.getElementById('variantRowFeedback');
        if (!container || !addBtn) return;

        const defaultCombinations = [
            { size: 'S (1-2 thn)', color: 'Dusty Pink', code: '#E8B4B8', stock: 15 },
            { size: 'M (3-4 thn)', color: 'Dusty Pink', code: '#E8B4B8', stock: 20 },
            { size: 'L (5-6 thn)', color: 'Sage Green', code: '#8EAC90', stock: 12 },
        ];

        function showRowFeedback(msg) {
            if (!feedbackEl) return;
            feedbackEl.textContent = msg;
            feedbackEl.classList.remove('d-none');
        }

        function hideRowFeedback() {
            feedbackEl?.classList.add('d-none');
        }

        function createVariantRow(data = {}) {
            const idx = variantIndex++;
            const sizeVal = data.size || 'S (1-2 thn)';
            const colorVal = data.color || 'Dusty Pink';
            const colorCode = /^#[0-9a-fA-F]{6}$/.test(String(data.code || '')) ? data.code : '#E8B4B8';
            const stockVal = data.stock !== undefined ? data.stock : 10;
            const skuVal = data.sku || `SKU-AUTO-${idx + 1}`;

            const row = document.createElement('div');
            row.className = 'p-3 bg-light rounded-3 border position-relative variant-row';
            row.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-secondary">Varian #${idx + 1}</span>
                    <button type="button" class="btn btn-sm text-danger p-0 delete-row-btn" title="Hapus varian" aria-label="Hapus varian">
                        <i class="bi bi-x-circle fs-5"></i>
                    </button>
                </div>
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label small text-muted mb-1">SKU Unik <span class="text-danger">*</span></label>
                        <input type="text" name="variants[${idx}][sku]" class="form-control form-control-sm font-monospace text-uppercase js-sku-input" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label small text-muted mb-1">Ukuran <span class="text-danger">*</span></label>
                        <input type="text" name="variants[${idx}][size]" class="form-control form-control-sm js-size-input" required placeholder="S (1-2 thn)">
                    </div>
                    <div class="col-7">
                        <label class="form-label small text-muted mb-1">Warna <span class="text-danger">*</span></label>
                        <input type="text" name="variants[${idx}][color]" class="form-control form-control-sm js-color-input" required placeholder="Dusty Pink">
                    </div>
                    <div class="col-5">
                        <label class="form-label small text-muted mb-1">Swatch Hex</label>
                        <input type="color" name="variants[${idx}][color_code]" class="form-control form-control-sm form-control-color w-100 js-code-input">
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Stok Awal Fisik</label>
                        <input type="number" name="variants[${idx}][initial_stock]" min="0" class="form-control form-control-sm js-stock-input" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted mb-1">Batas Menipis</label>
                        <input type="number" name="variants[${idx}][min_stock_threshold]" value="5" min="0" class="form-control form-control-sm" required>
                    </div>
                </div>
            `;

            row.querySelector('.js-sku-input').value = skuVal;
            row.querySelector('.js-size-input').value = sizeVal;
            row.querySelector('.js-color-input').value = colorVal;
            row.querySelector('.js-code-input').value = colorCode;
            row.querySelector('.js-stock-input').value = stockVal;

            row.querySelector('.delete-row-btn')?.addEventListener('click', () => {
                if (container.querySelectorAll('.variant-row').length > 1) {
                    hideRowFeedback();
                    row.remove();
                } else {
                    showRowFeedback('Minimal harus ada 1 variasi SKU produk.');
                }
            });

            hideRowFeedback();
            container.appendChild(row);
        }

        addBtn.addEventListener('click', () => createVariantRow());
        form?.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
        });

        defaultCombinations.forEach(c => createVariantRow(c));
    })();
</script>
@endpush
