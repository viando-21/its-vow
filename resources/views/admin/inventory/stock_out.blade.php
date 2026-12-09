@extends('layouts.admin')

@section('page_title', 'Input Stok Keluar Manual')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1 text-danger">Pengeluaran Stok Manual (Stock Out)</h2>
        <p class="text-muted small mb-0">Catat pengurangan unit persediaan dari rak tertentu (barang rusak, afkir, atau sample).</p>
    </div>
    <a href="{{ route('admin.inventory.movements') }}" class="btn btn-outline-vow btn-sm">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Mutasi</span>
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="surface-card p-4 p-md-5">
            <div class="alert alert-warning border small mb-4">
                <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>
                Pengurangan stok manual akan tercatat permanen di riwayat mutasi stok dan ditolak jika melebihi stok tersedia pada rak terpilih.
            </div>

            <form action="{{ route('admin.inventory.stock_out.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="stockOutVariant" class="form-label small fw-bold">Pilih Varian SKU Produk <span class="text-danger">*</span></label>
                    <select id="stockOutVariant" name="product_variant_id" class="form-select" required>
                        <option value="">-- Pilih SKU Produk --</option>
                        @foreach($variants as $variant)
                            @php
                                $rackInfo = $variant->inventoryBalances
                                    ->filter(fn($b) => $b->location)
                                    ->map(fn($b) => $b->location->code . ':' . max(0, $b->physical_stock - $b->reserved_stock))
                                    ->implode(', ');
                            @endphp
                            <option value="{{ $variant->id }}" {{ old('product_variant_id') == $variant->id ? 'selected' : '' }}>
                                [{{ $variant->sku }}] {{ $variant->product->name }} - {{ $variant->size }} ({{ $variant->color }}) | Total Tersedia: {{ $variant->available_stock }}{{ $rackInfo ? " ({$rackInfo})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if($store)
                    <input type="hidden" name="warehouse_id" value="{{ $store->id }}">
                @endif

                <div class="mb-3">
                    <label for="stockOutLocation" class="form-label small fw-bold">Rak Asal di Toko ({{ $store->name ?? 'Toko Its Vow' }}) <span class="text-danger">*</span></label>
                    <select id="stockOutLocation" name="warehouse_location_id" class="form-select" required>
                        <option value="">-- Pilih Rak Asal di Toko --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('warehouse_location_id') == $loc->id ? 'selected' : '' }}>
                                [{{ $loc->code }}] {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="stockOutQty" class="form-label small fw-bold">Jumlah Unit Keluar (pcs) <span class="text-danger">*</span></label>
                    <input type="number" id="stockOutQty" name="quantity" min="1" step="1" value="{{ old('quantity') }}" class="form-control" placeholder="Minimal 1 unit" required>
                </div>

                <div class="mb-4">
                    <label for="stockOutNotes" class="form-label small fw-bold">Alasan Pengeluaran Stok (Maks. 255 karakter) <span class="text-danger">*</span></label>
                    <textarea id="stockOutNotes" name="notes" rows="3" maxlength="255" class="form-control" placeholder="Contoh: Barang afkir cacat jahitan setelah QC" required>{{ old('notes') }}</textarea>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-danger py-2 fw-semibold">
                        <i class="bi bi-box-arrow-up me-1" aria-hidden="true"></i> Kurangi Stok Rak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
