@extends('layouts.admin')

@section('page_title', 'Kategori Produk')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Kelola Kategori Produk</h2>
        <p class="text-muted small mb-0">Atur kategori pakaian anak untuk pengelompokan katalog toko. Kategori yang masih memiliki produk tidak dapat dihapus.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-tags me-1" aria-hidden="true"></i> Katalog Produk
        </a>
        <button type="button" class="btn btn-primary-vow btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Kategori
        </button>
    </div>
</div>

<div class="surface-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <span class="fw-bold small text-muted text-uppercase">Daftar Kategori ({{ $categories->count() }} Kategori)</span>
        <form action="{{ route('admin.categories.index') }}" method="GET" class="d-flex align-items-center gap-1">
            <input type="text" name="q" value="{{ $search ?? request('q') }}" maxlength="100" class="form-control form-control-sm" placeholder="Cari nama atau slug..." aria-label="Cari kategori produk">
            <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="Cari">
                <i class="bi bi-search" aria-hidden="true"></i>
            </button>
            @if(!empty($search))
                <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-bordered align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Keterangan</th>
                    <th class="text-center">Jumlah Produk</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    @php
                        $archivedCount = max(0, ($category->total_products_count ?? 0) - ($category->products_count ?? 0));
                        $hasAnyProducts = ($category->total_products_count ?? 0) > 0;
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $category->name }}</td>
                        <td class="font-monospace text-muted">{{ $category->slug }}</td>
                        <td class="text-muted">{{ $category->description ?: '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $category->products_count > 0 ? 'bg-primary' : 'bg-secondary' }}">
                                {{ $category->products_count }} aktif
                            </span>
                            @if($archivedCount > 0)
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">+ {{ $archivedCount }} diarsipkan</div>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($category->is_active)
                                <span class="badge bg-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-bs-toggle="modal" data-bs-target="#editCategoryModal_{{ $category->id }}" aria-label="Ubah kategori {{ $category->name }}" title="Ubah Kategori">
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </button>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-inline" data-confirm-message="Hapus kategori {{ $category->name }}?" data-confirm-label="Ya, Hapus" data-confirm-variant="btn-danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger py-0 px-2" aria-label="Hapus kategori {{ $category->name }}" title="{{ $hasAnyProducts ? 'Kategori masih memiliki produk' : 'Hapus Kategori' }}" {{ $hasAnyProducts ? 'disabled' : '' }}>
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            @if(!empty($search))
                                Tidak ada kategori yang cocok dengan pencarian "{{ $search }}".
                            @else
                                Belum ada kategori produk yang didaftarkan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm">
            <form action="{{ route('admin.categories.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h3 class="modal-title fs-6 fw-bold mb-0" id="addCategoryModalLabel">Tambah Kategori Produk Baru</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="addCategoryName" class="form-label small fw-bold">Nama Kategori (Maks. 100 karakter) <span class="text-danger">*</span></label>
                        <input type="text" id="addCategoryName" name="name" maxlength="100" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Aksesoris Anak" required>
                    </div>
                    <div class="mb-3">
                        <label for="addCategoryDescription" class="form-label small fw-bold">Keterangan (Maks. 255 karakter)</label>
                        <textarea id="addCategoryDescription" name="description" maxlength="255" rows="2" class="form-control" placeholder="Deskripsi singkat kategori...">{{ old('description') }}</textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="addCategoryActive" name="is_active" value="1" checked>
                        <label class="form-check-label small fw-bold" for="addCategoryActive">Kategori Aktif di Toko</label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary-vow">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

@foreach($categories as $category)
    <div class="modal fade" id="editCategoryModal_{{ $category->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-sm">
                <form action="{{ route('admin.categories.update', $category) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header border-bottom">
                        <h3 class="modal-title fs-6 fw-bold mb-0">Ubah Kategori: {{ $category->name }}</h3>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editCategoryName_{{ $category->id }}" class="form-label small fw-bold">Nama Kategori (Maks. 100 karakter) <span class="text-danger">*</span></label>
                            <input type="text" id="editCategoryName_{{ $category->id }}" name="name" maxlength="100" value="{{ $category->name }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="editCategoryDescription_{{ $category->id }}" class="form-label small fw-bold">Keterangan (Maks. 255 karakter)</label>
                            <textarea id="editCategoryDescription_{{ $category->id }}" name="description" maxlength="255" rows="2" class="form-control">{{ $category->description }}</textarea>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="editCategoryActive_{{ $category->id }}" name="is_active" value="1" {{ $category->is_active ? 'checked' : '' }}>
                            <label class="form-check-label small fw-bold" for="editCategoryActive_{{ $category->id }}">Kategori Aktif di Toko</label>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary-vow">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection
