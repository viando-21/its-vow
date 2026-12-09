@extends('layouts.shop')

@section('title', "Keranjang Belanja | It's Vow")

@section('content')
<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('shop.index') }}" class="text-decoration-none text-muted">Katalog</a></li>
                <li class="breadcrumb-item active" aria-current="page">Keranjang Belanja</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h2 fw-bold mb-0">Keranjang Belanja</h1>
        <a href="{{ route('shop.index') }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Lanjut Belanja
        </a>
    </div>

    @if(!$cart || $cart->items->isEmpty())
        <div class="p-5 text-center surface-card my-4">
            <div class="rounded-circle d-inline-flex p-4 mb-3" style="background-color: var(--iv-cream);">
                <i class="bi bi-bag-x fs-1 text-muted"></i>
            </div>
            <h4 class="fw-bold">Keranjang Anda Masih Kosong</h4>
            <p class="text-muted small mb-4">Temukan pakaian anak favorit dengan bahan lembut dan adem untuk buah hati.</p>
            <a href="{{ route('shop.index') }}" class="btn btn-primary-vow px-4 py-2">
                Mulai Belanja Sekarang
            </a>
        </div>
    @else
        <div class="row g-4">
            <!-- Cart Items List -->
            <div class="col-lg-8">
                <div class="surface-card p-4">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="text-muted small text-uppercase" style="border-bottom: 2px solid var(--iv-border);">
                                <tr>
                                    <th style="min-width: 250px;">Produk & Variasi</th>
                                    <th>Harga</th>
                                    <th style="min-width: 140px;">Jumlah</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cart->items as $item)
                                    @php
                                        $variant = $item->productVariant;
                                        $product = $variant?->product;
                                    @endphp
                                    @continue(!$variant || !$product)
                                    @php
                                        $isLowStock = $variant->available_stock < $item->quantity;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" class="rounded-3 border" style="width: 64px; height: 64px; object-fit: cover;">
                                                <div>
                                                    <h6 class="fw-bold mb-1">
                                                        <a href="{{ route('shop.show', $product->slug) }}" class="text-dark text-decoration-none">
                                                            {{ $product->name }}
                                                        </a>
                                                    </h6>
                                                    <div class="small text-muted">
                                                        SKU: <span class="font-monospace fw-bold">{{ $variant->sku }}</span>
                                                    </div>
                                                    <div class="d-flex gap-2 mt-1">
                                                        <span class="badge bg-light text-dark border">{{ $variant->size }}</span>
                                                        <span class="badge bg-light text-dark border d-flex align-items-center gap-1">
                                                            <span class="color-swatch-dot" style="width: 10px; height: 10px; background-color: {{ $variant->color_code ?? '#ccc' }};"></span>
                                                            {{ $variant->color }}
                                                        </span>
                                                    </div>
                                                    @if($isLowStock)
                                                        <div class="badge bg-danger mt-1">
                                                            Stok tersisa hanya {{ $variant->available_stock }} pcs!
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">
                                                Rp {{ number_format($variant->price, 0, ',', '.') }}
                                            </div>
                                        </td>
                                        <td>
                                            <form action="{{ route('cart.update', $item) }}" method="POST" class="d-flex align-items-center gap-1">
                                                @csrf
                                                @method('PATCH')
                                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $variant->available_stock }}" class="form-control form-control-sm text-center fw-bold" style="width: 65px;">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Perbarui Jumlah">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-success">
                                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                            </div>
                                        </td>
                                        <td>
                                            <form action="{{ route('cart.remove', $item) }}" method="POST" data-confirm-message="Hapus item ini dari keranjang?" data-confirm-label="Ya, Hapus" data-confirm-variant="btn-danger">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Hapus" aria-label="Hapus item dari keranjang">
                                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Order Summary Card -->
            <div class="col-lg-4">
                <div class="p-4 surface-card sticky-lg-top" style="top: 84px;">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Ringkasan Pesanan</h5>

                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Total Kuantitas:</span>
                        <span class="fw-bold">{{ $cart->total_items_count }} pcs</span>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Subtotal Produk:</span>
                        <span class="fw-bold fs-6">Rp {{ number_format($cart->total_amount, 0, ',', '.') }}</span>
                    </div>

                    <div class="p-3 rounded-3 mb-3 small" style="background-color: var(--iv-cream);">
                        <i class="bi bi-info-circle text-primary me-1"></i> Biaya pengiriman dan estimasi kurir akan dihitung di halaman checkout berikutnya.
                    </div>

                    <div class="border-top pt-3 mb-4 d-flex justify-content-between align-items-baseline">
                        <span class="fw-bold">Estimasi Total:</span>
                        <span class="fs-4 fw-extrabold" style="color: var(--iv-sage-dark);">
                            Rp {{ number_format($cart->total_amount, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary-vow py-3 d-flex align-items-center justify-content-center gap-2">
                            <span>Lanjut ke Checkout</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
