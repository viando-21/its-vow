@extends('layouts.shop')

@section('title', "Katalog Pakaian Anak | It's Vow")
@section('meta_description', "Jelajahi koleksi busana anak It's Vow dengan filter kategori, ukuran, warna, dan ketersediaan stok real-time.")

@section('content')
<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Katalog Produk</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">Katalog Pakaian Anak</h1>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4">
        <aside class="col-lg-3" aria-label="Filter produk">
            <div class="surface-card p-3 sticky-lg-top" style="top: 84px;">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-funnel me-1" aria-hidden="true"></i> Filter Produk</h2>
                    <a href="{{ route('shop.index') }}" class="small text-decoration-none text-muted">Reset</a>
                </div>

                <form action="{{ route('shop.index') }}" method="GET">
                    <div class="mb-3">
                        <label for="catalogSearch" class="form-label small fw-bold">Cari Nama / Kode</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="catalogSearch" name="q" maxlength="100" value="{{ request('q') }}" class="form-control" placeholder="Contoh: Linen Dress">
                            <button class="btn btn-outline-secondary" type="submit" aria-label="Cari produk">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="catalogCategory" class="form-label small fw-bold">Kategori</label>
                        <select id="catalogCategory" name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>
                                    {{ $cat->name }} ({{ $cat->products_count }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="catalogSize" class="form-label small fw-bold">Ukuran</label>
                        <select id="catalogSize" name="size" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Ukuran</option>
                            @foreach($availableSizes as $sz)
                                <option value="{{ $sz }}" {{ request('size') === $sz ? 'selected' : '' }}>
                                    {{ $sz }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="catalogColor" class="form-label small fw-bold">Warna</label>
                        <select id="catalogColor" name="color" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Warna</option>
                            @foreach($availableColors as $col)
                                <option value="{{ $col }}" {{ request('color') === $col ? 'selected' : '' }}>
                                    {{ $col }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="inStockCheck" {{ request('in_stock') ? 'checked' : '' }} onchange="this.form.submit()">
                        <label class="form-check-label small fw-medium" for="inStockCheck">Hanya Stok Tersedia</label>
                    </div>

                    <input type="hidden" name="sort" value="{{ request('sort', 'latest') }}">

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary-vow btn-sm">Terapkan Filter</button>
                    </div>
                </form>
            </div>
        </aside>

        <div class="col-lg-9">
            <div class="surface-card p-3 mb-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div class="small text-muted">
                    Menampilkan <span class="fw-bold text-dark">{{ $products->total() }}</span> produk
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="catalogSort" class="small text-muted text-nowrap mb-0">Urutkan:</label>
                    <form action="{{ route('shop.index') }}" method="GET" class="d-inline">
                        @foreach(request()->except('sort') as $k => $v)
                            @if(is_scalar($v))
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <select id="catalogSort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="best_seller" {{ request('sort') == 'best_seller' ? 'selected' : '' }}>Best Seller</option>
                            <option value="price_asc" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Harga: Rendah ke Tinggi</option>
                            <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Harga: Tinggi ke Rendah</option>
                            <option value="name_asc" {{ request('sort') == 'name_asc' ? 'selected' : '' }}>Nama A - Z</option>
                        </select>
                    </form>
                </div>
            </div>

            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-md-3">
                @forelse($products as $product)
                    <div class="col">
                        <article class="product-card">
                            <div class="product-card-img-wrapper">
                                <div class="product-badge-overlay">
                                    @if($product->total_available_stock <= 0)
                                        <span class="badge badge-out-of-stock">Stok Habis</span>
                                    @elseif($product->is_new_arrival)
                                        <span class="badge badge-vow-pink">Baru</span>
                                    @endif
                                    @if($product->is_best_seller && $product->total_available_stock > 0)
                                        <span class="badge badge-vow-sage">Favorit</span>
                                    @endif
                                </div>
                                <a href="{{ route('shop.show', $product->slug) }}">
                                    <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" width="480" height="600" loading="lazy" class="product-card-img">
                                </a>
                            </div>

                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="text-muted small mb-1">{{ $product->category->name ?? 'Koleksi' }}</div>
                                <h2 class="h6 fw-bold mb-2">
                                    <a href="{{ route('shop.show', $product->slug) }}" class="text-dark text-decoration-none">
                                        {{ $product->name }}
                                    </a>
                                </h2>

                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    @foreach($product->variants->take(4) as $v)
                                        <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                                            {{ $v->size }}
                                        </span>
                                    @endforeach
                                    @if($product->variants->count() > 4)
                                        <span class="badge bg-light text-muted border" style="font-size: 0.7rem;">+{{ $product->variants->count() - 4 }}</span>
                                    @endif
                                </div>

                                <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                    <div>
                                        <div class="fw-bold" style="color: var(--iv-teal);">
                                            Rp {{ number_format($product->base_price, 0, ',', '.') }}
                                        </div>
                                        <div style="font-size: 0.78rem;">
                                            @if($product->total_available_stock > 0)
                                                <span class="text-success">Sisa {{ $product->total_available_stock }} pcs</span>
                                            @else
                                                <span class="text-danger fw-semibold">Stok Habis</span>
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('shop.show', $product->slug) }}" class="btn btn-sm btn-outline-vow">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="surface-card py-5 px-3 text-center">
                            <i class="bi bi-search fs-2 text-muted d-block mb-2" aria-hidden="true"></i>
                            <h2 class="h5 fw-bold">Tidak ada produk yang ditemukan</h2>
                            <p class="text-muted small mb-3">
                                @if(request('q'))
                                    Tidak ada hasil untuk kata kunci "{{ request('q') }}". Coba gunakan kata kunci lain atau atur ulang filter.
                                @else
                                    Belum ada produk yang tersedia untuk filter ini.
                                @endif
                            </p>
                            <a href="{{ route('shop.index') }}" class="btn btn-primary-vow btn-sm">Tampilkan Semua Produk</a>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mt-4 d-flex justify-content-center">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection
