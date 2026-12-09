@extends('layouts.shop')

@section('title', "Riwayat Pesanan Saya | It's Vow")

@section('content')
<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Pesanan Saya</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">Riwayat Pesanan Saya</h1>
            <p class="text-muted small">Pantau status transaksi, pembayaran Midtrans, dan pengiriman pakaian anak Anda.</p>
        </div>
        <a href="{{ route('shop.index') }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-bag-plus me-1"></i> Belanja Lagi
        </a>
    </div>

    @if($orders->isEmpty())
        <div class="p-5 text-center surface-card my-4">
            <div class="rounded-circle d-inline-flex p-4 mb-3" style="background-color: var(--iv-cream);">
                <i class="bi bi-receipt fs-1 text-muted"></i>
            </div>
            <h4 class="fw-bold">Belum Ada Transaksi</h4>
            <p class="text-muted small mb-4">Anda belum memiliki riwayat pembelian di It's Vow.</p>
            <a href="{{ route('shop.index') }}" class="btn btn-primary-vow px-4 py-2">Mulai Belanja</a>
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach($orders as $order)
                <div class="surface-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-3 border-bottom gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <span class="badge bg-light text-dark border font-monospace py-2 px-3 fs-6">
                                #{{ $order->order_number }}
                            </span>
                            <span class="text-muted small">
                                <i class="bi bi-clock me-1"></i>{{ $order->created_at->format('d M Y, H:i') }} WIB
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge {{ $order->payment_status_badge_class }} py-2 px-3">
                                Pembayaran: {{ $order->payment_status_label }}
                            </span>
                            <!-- Fulfillment Status Badge -->
                            <span class="badge {{ $order->fulfillment_status_badge_class }} py-2 px-3">
                                Status: {{ $order->fulfillment_status_label }}
                            </span>
                        </div>
                    </div>

                    <!-- Order items summary -->
                    <div class="row align-items-center g-3">
                        <div class="col-md-7">
                            <div class="d-flex flex-column gap-2">
                                @foreach($order->items as $item)
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-check2 text-success"></i>
                                        <span class="fw-semibold small">{{ $item->product_name }}</span>
                                        <span class="badge bg-light text-muted border" style="font-size: 0.7rem;">{{ $item->size }} / {{ $item->color }}</span>
                                        <span class="text-muted small">&times; {{ $item->quantity }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-md-5 text-md-end">
                            <div class="small text-muted">Total Pembayaran</div>
                            <div class="fs-5 fw-bold mb-3" style="color: var(--iv-sage-dark);">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </div>

                            <div class="d-flex justify-content-md-end gap-2">
                                @if($order->isPendingPayment())
                                    <a href="{{ route('orders.payment', $order) }}" class="btn btn-primary-vow btn-sm">
                                        <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
                                    </a>
                                @endif
                                <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-vow btn-sm">
                                    Detail Pesanan <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 d-flex justify-content-center">
            {{ $orders->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
