@extends('layouts.admin')

@section('page_title', 'Penyimpanan Rak Toko')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Penyimpanan Rak di Toko</h2>
        <p class="text-muted small mb-0">Kelola seluruh rak penyimpanan stok pakaian anak di toko Its Vow. Rak yang masih memiliki stok tidak dapat dihapus.</p>
    </div>
    <button type="button" class="btn btn-primary-vow btn-sm" data-bs-toggle="modal" data-bs-target="#addLocationModal_{{ $store->id }}">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Tambah Rak Toko</span>
    </button>
</div>

@php
    $totalStorePhysical = $store->inventoryBalances->sum('physical_stock');
    $totalStoreReserved = $store->inventoryBalances->sum('reserved_stock');
    $totalRacks = $store->locations->count();
@endphp

<!-- Informasi Toko Tunggal -->
<div class="surface-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-dark font-monospace">{{ $store->code }}</span>
                <span class="badge badge-vow-sage">Toko Utama</span>
                <span class="badge bg-success">Aktif</span>
            </div>
            <h3 class="h5 fw-bold mb-1">{{ $store->name }}</h3>
            <div class="text-muted small mb-1">
                <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $store->address ?? 'Bakungan, Wedomartani, Ngemplak, Sleman' }}
            </div>
            <div class="text-muted small">
                <i class="bi bi-telephone me-1" aria-hidden="true"></i>Kontak: Salsabilla ({{ $store->phone ?? '+62 888-0270-6779' }})
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="px-3 py-2 rounded border bg-light text-center">
                <div class="text-muted small">Jumlah Rak</div>
                <div class="fw-bold fs-5">{{ $totalRacks }}</div>
            </div>
            <div class="px-3 py-2 rounded border bg-light text-center">
                <div class="text-muted small">Total Stok Toko</div>
                <div class="fw-bold fs-5">{{ number_format($totalStorePhysical, 0, ',', '.') }} unit</div>
            </div>
            <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-vow btn-sm">
                <i class="bi bi-gear" aria-hidden="true"></i>
                <span>Ubah Info Toko</span>
            </a>
        </div>
    </div>
</div>

<!-- Daftar Rak Penyimpanan di Toko -->
<div class="surface-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <span class="fw-bold small text-muted text-uppercase">Daftar Rak Penyimpanan di Toko ({{ $totalRacks }} Rak)</span>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form action="{{ route('admin.warehouses.index') }}" method="GET" class="d-flex align-items-center gap-1">
                <input type="text" name="q" value="{{ $search ?? request('q') }}" maxlength="100" class="form-control form-control-sm" placeholder="Cari kode/nama rak..." aria-label="Cari rak penyimpanan">
                <button type="submit" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
                @if(!empty($search))
                    <a href="{{ route('admin.warehouses.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset pencarian">Reset</a>
                @endif
            </form>
            <button type="button" class="btn btn-sm btn-outline-vow" data-bs-toggle="modal" data-bs-target="#addLocationModal_{{ $store->id }}">
                <i class="bi bi-plus" aria-hidden="true"></i>
                <span>Tambah Rak</span>
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Kode Rak</th>
                    <th>Nama Rak</th>
                    <th>Keterangan</th>
                    <th class="text-center">Stok Fisik</th>
                    <th class="text-center">Direservasi</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($store->locations as $loc)
                    @php
                        $rackStock = $loc->inventoryBalances->sum('physical_stock');
                        $rackReserved = $loc->inventoryBalances->sum('reserved_stock');
                    @endphp
                    <tr>
                        <td class="font-monospace fw-bold">{{ $loc->code }}</td>
                        <td class="fw-semibold">{{ $loc->name }}</td>
                        <td class="text-muted">{{ $loc->description ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $rackStock > 0 ? 'bg-success' : 'bg-secondary' }}">
                                {{ $rackStock }} unit
                            </span>
                        </td>
                        <td class="text-center text-muted">{{ $rackReserved }} unit</td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editLocationModal_{{ $loc->id }}" aria-label="Ubah rak {{ $loc->code }}" title="Ubah Rak">
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </button>
                            <form action="{{ route('admin.warehouses.locations.destroy', $loc) }}" method="POST" class="d-inline" data-confirm-message="Hapus rak {{ $loc->code }} ({{ $loc->name }})?" data-confirm-label="Ya, Hapus" data-confirm-variant="btn-danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger py-0 px-2" aria-label="Hapus rak {{ $loc->code }}" title="Hapus Rak" {{ ($rackStock > 0 || $rackReserved > 0) ? 'disabled' : '' }}>
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            @if(!empty($search))
                                Tidak ada rak yang cocok dengan pencarian "{{ $search }}".
                            @else
                                Belum ada rak penyimpanan yang didaftarkan di toko.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Rak Toko -->
<div class="modal fade" id="addLocationModal_{{ $store->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0">
            <form action="{{ route('admin.warehouses.locations.store', $store) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h3 class="modal-title h5 fw-bold">Tambah Rak di {{ $store->name }}</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="addLocCode_{{ $store->id }}" class="form-label small fw-bold">Kode Rak <span class="text-danger">*</span></label>
                        <input type="text" id="addLocCode_{{ $store->id }}" name="code" maxlength="50" class="form-control font-monospace text-uppercase" placeholder="Contoh: RAK-C2" required>
                    </div>
                    <div class="mb-3">
                        <label for="addLocName_{{ $store->id }}" class="form-label small fw-bold">Nama Rak (Maks. 100 karakter) <span class="text-danger">*</span></label>
                        <input type="text" id="addLocName_{{ $store->id }}" name="name" maxlength="100" class="form-control" placeholder="Contoh: Rak Susun Dress Bayi" required>
                    </div>
                    <div class="mb-0">
                        <label for="addLocDesc_{{ $store->id }}" class="form-label small fw-bold">Keterangan (Maks. 255 karakter)</label>
                        <input type="text" id="addLocDesc_{{ $store->id }}" name="description" maxlength="255" class="form-control" placeholder="Contoh: Area depan dekat kasir">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-vow btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-vow btn-sm">Simpan Rak</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($store->locations as $loc)
    <!-- Modal Edit Rak Toko -->
    <div class="modal fade" id="editLocationModal_{{ $loc->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0">
                <form action="{{ route('admin.warehouses.locations.update', $loc) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header border-bottom">
                        <h3 class="modal-title h5 fw-bold">Ubah Data Rak {{ $loc->code }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editLocCode_{{ $loc->id }}" class="form-label small fw-bold">Kode Rak <span class="text-danger">*</span></label>
                            <input type="text" id="editLocCode_{{ $loc->id }}" name="code" maxlength="50" value="{{ $loc->code }}" class="form-control font-monospace text-uppercase" required>
                        </div>
                        <div class="mb-3">
                            <label for="editLocName_{{ $loc->id }}" class="form-label small fw-bold">Nama Rak (Maks. 100 karakter) <span class="text-danger">*</span></label>
                            <input type="text" id="editLocName_{{ $loc->id }}" name="name" maxlength="100" value="{{ $loc->name }}" class="form-control" required>
                        </div>
                        <div class="mb-0">
                            <label for="editLocDesc_{{ $loc->id }}" class="form-label small fw-bold">Keterangan (Maks. 255 karakter)</label>
                            <input type="text" id="editLocDesc_{{ $loc->id }}" name="description" maxlength="255" value="{{ $loc->description }}" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-outline-vow btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary-vow btn-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
