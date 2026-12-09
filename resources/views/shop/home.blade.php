@extends('layouts.shop')

@section('title', "It's Vow | Pakaian Anak Minimalis & Nyaman")

@section('content')
<section class="py-4 py-lg-5 border-bottom bg-white">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6">
                <p class="small text-uppercase fw-semibold mb-2" style="color: var(--iv-teal); letter-spacing: 0.08em;">
                    Koleksi Pakaian Anak It's Vow
                </p>
                <h1 class="display-5 fw-extrabold mb-3" style="line-height: 1.15;">
                    Little Looks, <span style="color: var(--iv-teal);">Big Love.</span>
                </h1>
                <p class="text-muted mb-4" style="font-size: 1.05rem; max-width: 52ch;">
                    Busana anak berbahan French Linen dan Organic Cotton yang sejuk untuk iklim tropis, lengkap dengan pengecekan stok langsung per ukuran dan warna.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('shop.index') }}" class="btn btn-primary-vow">
                        <i class="bi bi-bag" aria-hidden="true"></i>
                        <span>Belanja Koleksi</span>
                    </a>
                    <a href="{{ route('about') }}" class="btn btn-outline-vow">
                        Kenali Bahan Kami
                    </a>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="mx-auto surface-card overflow-hidden" style="max-width: 420px;">
                    <img src="{{ asset('images/products/editorial-hero.svg') }}"
                         alt="Koleksi pakaian anak It's Vow berbahan linen dan katun organik"
                         width="480"
                         height="600"
                         fetchpriority="high"
                         class="img-fluid w-100"
                         style="aspect-ratio: 4 / 5; object-fit: cover;">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-4 border-bottom" style="background-color: var(--iv-bg);">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h2 class="h4 fw-bold mb-0">Telusuri Kategori</h2>
            </div>
            <a href="{{ route('shop.index') }}" class="small fw-semibold text-decoration-none" style="color: var(--iv-teal);">
                Semua Kategori
            </a>
        </div>

        <div class="row g-3 row-cols-2 row-cols-md-3 row-cols-lg-5">
            @foreach($categories as $category)
                <div class="col">
                    <a href="{{ route('shop.index', ['category' => $category->slug]) }}" class="text-decoration-none d-block h-100">
                        <div class="surface-card p-3 h-100 d-flex flex-column justify-content-between">
                            <div class="fw-bold text-dark small mb-1">{{ $category->name }}</div>
                            <div class="text-muted" style="font-size: 0.8rem;">{{ $category->products_count }} produk</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">New Arrivals</h2>
                <p class="text-muted small mb-0">Model terbaru yang tersedia untuk dipesan langsung.</p>
            </div>
            <a href="{{ route('shop.index') }}" class="btn btn-outline-vow btn-sm">
                Lihat Katalog Lengkap
            </a>
        </div>

        <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4">
            @forelse($newArrivals as $product)
                <div class="col">
                    <article class="product-card">
                        <div class="product-card-img-wrapper">
                            <div class="product-badge-overlay">
                                @if($product->total_available_stock <= 0)
                                    <span class="badge badge-out-of-stock">Stok Habis</span>
                                @elseif($product->is_new_arrival)
                                    <span class="badge badge-vow-pink">Baru</span>
                                @endif
                            </div>
                            <a href="{{ route('shop.show', $product->slug) }}">
                                <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" width="480" height="600" class="product-card-img">
                            </a>
                        </div>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <div class="text-muted small mb-1">{{ $product->category->name ?? 'Koleksi' }}</div>
                            <h3 class="h6 fw-bold mb-2">
                                <a href="{{ route('shop.show', $product->slug) }}" class="text-dark text-decoration-none">
                                    {{ $product->name }}
                                </a>
                            </h3>
                            <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="fw-bold" style="color: var(--iv-teal);">
                                        Rp {{ number_format($product->base_price, 0, ',', '.') }}
                                    </div>
                                    <div class="small" style="font-size: 0.78rem;">
                                        @if($product->total_available_stock > 0)
                                            <span class="text-success">Tersedia {{ $product->total_available_stock }} pcs</span>
                                        @else
                                            <span class="text-danger fw-semibold">Stok Habis</span>
                                        @endif
                                    </div>
                                </div>
                                <a href="{{ route('shop.show', $product->slug) }}" class="btn btn-sm btn-outline-vow">
                                    Pilih
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="surface-card p-5 text-center">
                        <h3 class="h6 fw-bold mb-1">Belum ada produk baru</h3>
                        <p class="text-muted small mb-0">Silakan cek seluruh koleksi melalui halaman katalog.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section class="py-5" style="background-color: var(--iv-bg);">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <h2 class="h3 fw-bold mb-1">Best Sellers</h2>
                <p class="text-muted small mb-0">Pilihan favorit orang tua untuk kenyamanan sehari-hari.</p>
            </div>
            <a href="{{ route('shop.index', ['sort' => 'best_seller']) }}" class="btn btn-outline-vow btn-sm">
                Semua Best Seller
            </a>
        </div>

        <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4">
            @forelse($bestSellers as $product)
                <div class="col">
                    <article class="product-card">
                        <div class="product-card-img-wrapper">
                            <div class="product-badge-overlay">
                                @if($product->total_available_stock <= 0)
                                    <span class="badge badge-out-of-stock">Stok Habis</span>
                                @else
                                    <span class="badge badge-vow-sage">Favorit</span>
                                @endif
                            </div>
                            <a href="{{ route('shop.show', $product->slug) }}">
                                <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" width="480" height="600" loading="lazy" class="product-card-img">
                            </a>
                        </div>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <div class="text-muted small mb-1">{{ $product->category->name ?? 'Koleksi' }}</div>
                            <h3 class="h6 fw-bold mb-2">
                                <a href="{{ route('shop.show', $product->slug) }}" class="text-dark text-decoration-none">
                                    {{ $product->name }}
                                </a>
                            </h3>
                            <div class="mt-auto pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="fw-bold" style="color: var(--iv-teal);">
                                        Rp {{ number_format($product->base_price, 0, ',', '.') }}
                                    </div>
                                    <div class="small" style="font-size: 0.78rem;">
                                        @if($product->total_available_stock > 0)
                                            <span class="text-success">Tersedia {{ $product->total_available_stock }} pcs</span>
                                        @else
                                            <span class="text-danger fw-semibold">Stok Habis</span>
                                        @endif
                                    </div>
                                </div>
                                <a href="{{ route('shop.show', $product->slug) }}" class="btn btn-sm btn-outline-vow">
                                    Pilih
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="surface-card p-5 text-center">
                        <p class="text-muted small mb-0">Belum ada produk favorit saat ini.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
