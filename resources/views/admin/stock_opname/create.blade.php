@extends('layouts.admin')

@section('page_title', 'Mulai Sesi Stock Opname Baru')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1">Buat Sesi Stock Opname Berdasarkan Rak</h2>
        <p class="text-muted small mb-0">Sistem membekukan saldo stok sistem pada rak terpilih ke dalam lembar kerja pemeriksaan.</p>
    </div>
    <a href="{{ route('admin.stock_opname.index') }}" class="btn btn-outline-vow btn-sm">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Daftar Sesi</span>
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="surface-card p-4 p-md-5">
            <form action="{{ route('admin.stock_opname.store') }}" method="POST">
                @csrf
                @if($store)
                    <input type="hidden" name="warehouse_id" value="{{ $store->id }}">
                @endif

                <div class="mb-3">
                    <label for="soLocation" class="form-label small fw-bold">Pilih Rak Penyimpanan Toko ({{ $store->name ?? 'Toko Its Vow' }}) <span class="text-danger">*</span></label>
                    <select id="soLocation" name="warehouse_location_id" class="form-select" required>
                        <option value="">-- Pilih Rak Penyimpanan Toko --</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('warehouse_location_id') == $loc->id ? 'selected' : '' }}>
                                [{{ $loc->code }}] {{ $loc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="soDate" class="form-label small fw-bold">Tanggal Pemeriksaan Fisik <span class="text-danger">*</span></label>
                        <input type="date" id="soDate" name="session_date" value="{{ old('session_date', date('Y-m-d')) }}" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label for="scopeSelect" class="form-label small fw-bold">Cakupan Varian <span class="text-danger">*</span></label>
                        <select name="scope" id="scopeSelect" class="form-select" required>
                            <option value="all" {{ old('scope') === 'all' ? 'selected' : '' }}>Semua Varian di Rak Ini</option>
                            <option value="selected" {{ old('scope') === 'selected' ? 'selected' : '' }}>Pilih Varian Tertentu</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="soTitle" class="form-label small fw-bold">Judul Sesi Opname (Maks. 100 karakter) <span class="text-danger">*</span></label>
                    <input type="text" id="soTitle" name="title" maxlength="100" value="{{ old('title', 'Stock Opname ' . date('F Y')) }}" class="form-control" required>
                </div>

                <div class="mb-4">
                    <label for="soNotes" class="form-label small fw-bold">Catatan Pemeriksaan (Maks. 255 karakter)</label>
                    <textarea id="soNotes" name="notes" rows="2" maxlength="255" class="form-control" placeholder="Instruksi pemeriksaan rak...">{{ old('notes') }}</textarea>
                </div>

                <div id="selectiveContainer" class="{{ old('scope') === 'selected' ? '' : 'd-none' }} p-3 rounded bg-light border mb-4">
                    <div class="form-label small fw-bold text-dark mb-2">Pilih SKU yang Akan Diperiksa:</div>
                    <div class="row g-2 overflow-auto" style="max-height: 240px;">
                        @foreach($categories as $category)
                            <div class="col-12 fw-bold small text-muted mt-2 border-bottom pb-1">{{ $category->name }}</div>
                            @foreach($category->products as $p)
                                @foreach($p->variants as $v)
                                    <div class="col-md-6">
                                        <div class="form-check small">
                                            <input class="form-check-input" type="checkbox" name="variant_ids[]" value="{{ $v->id }}" id="chk_{{ $v->id }}">
                                            <label class="form-check-label" for="chk_{{ $v->id }}">
                                                <span class="font-monospace fw-bold">{{ $v->sku }}</span> - {{ $p->name }} ({{ $v->size }}/{{ $v->color }})
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary-vow">
                        <i class="bi bi-play-circle" aria-hidden="true"></i>
                        <span>Buat Sesi & Buka Lembar Hitung</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const scopeSelect = document.getElementById('scopeSelect');
        const selectiveContainer = document.getElementById('selectiveContainer');

        scopeSelect?.addEventListener('change', () => {
            selectiveContainer.classList.toggle('d-none', scopeSelect.value !== 'selected');
        });
    })();
</script>
@endpush
