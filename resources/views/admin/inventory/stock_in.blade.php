@extends('layouts.admin')

@section('page_title', 'Input Stok Masuk')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1">Penerimaan Stok Masuk (Stock In)</h2>
        <p class="text-muted small mb-0">Catat penambahan unit pakaian anak ke rak penyimpanan toko.</p>
    </div>
    <a href="{{ route('admin.inventory.movements') }}" class="btn btn-outline-vow btn-sm">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Mutasi</span>
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="surface-card p-4 p-md-5">
            <form action="{{ route('admin.inventory.stock_in.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="stockInVariant" class="form-label small fw-bold">Pilih Varian SKU Produk <span class="text-danger">*</span></label>
                    <select id="stockInVariant" name="product_variant_id" class="form-select" required>
                        <option value="">-- Pilih SKU Produk --</option>
                        @foreach($variants as $variant)
                            <option value="{{ $variant->id }}" {{ old('product_variant_id', request('variant_id')) == $variant->id ? 'selected' : '' }}>
                                [{{ $variant->sku }}] {{ $variant->product->name }} - {{ $variant->size }} ({{ $variant->color }}) | Fisik: {{ $variant->physical_stock }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($store)
                    <input type="hidden" name="warehouse_id" value="{{ $store->id }}">
                @endif

                <div class="mb-3">
                    <label for="stockInLocation" class="form-label small fw-bold">Rak Penyimpanan di Toko ({{ $store->name ?? 'Toko Its Vow' }}) <span class="text-danger">*</span></label>
                    <select id="stockInLocation" name="warehouse_location_id" class="form-select" required>
                        <option value="">-- Pilih Rak Penyimpanan Toko --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('warehouse_location_id') == $loc->id ? 'selected' : '' }}>
                                [{{ $loc->code }}] {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="stockInQty" class="form-label small fw-bold">Jumlah Unit Masuk (pcs) <span class="text-danger">*</span></label>
                    <input type="number" id="stockInQty" name="quantity" min="1" step="1" value="{{ old('quantity') }}" class="form-control" placeholder="Minimal 1 unit" required>
                </div>

                <div class="mb-4">
                    <label for="stockInNotes" class="form-label small fw-bold">Keterangan (Maks. 255 karakter) <span class="text-danger">*</span></label>
                    <textarea id="stockInNotes" name="notes" rows="3" maxlength="255" class="form-control" placeholder="Contoh: Stok awal / penerimaan PO batch #102" required>{{ old('notes') }}</textarea>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary-vow">
                        <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i>
                        <span>Simpan Stok Masuk</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
