@extends('layouts.shop')

@section('title', 'Detail Pesanan #' . $order->order_number . " | It's Vow")

@section('content')
<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('orders.index') }}" class="text-decoration-none text-muted">Pesanan Saya</a></li>
                <li class="breadcrumb-item active" aria-current="page">#{{ $order->order_number }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4">
    <!-- Top Action Card -->
    <div class="surface-card p-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <span class="text-muted small">Nomor Pesanan</span>
                <h1 class="h3 fw-bold font-monospace mb-1">#{{ $order->order_number }}</h1>
                <div class="text-muted small">
                    Dibuat pada: {{ $order->created_at->format('d F Y, H:i') }} WIB
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge {{ $order->payment_status_badge_class }} py-2 px-3">
                    Pembayaran: {{ $order->payment_status_label }}
                </span>
                <span class="badge {{ $order->fulfillment_status_badge_class }} py-2 px-3">
                    Status: {{ $order->fulfillment_status_label }}
                </span>

                @if($order->isPendingPayment())
                    <a href="{{ route('orders.payment', $order) }}" class="btn btn-primary-vow btn-sm">
                        <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
                    </a>
                    <form action="{{ route('orders.cancel', $order) }}" method="POST" data-confirm-message="Apakah Anda yakin ingin membatalkan pesanan ini?" data-confirm-label="Ya, Batalkan" data-confirm-variant="btn-danger" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm">
                            Batalkan
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Items & Financial Breakdown -->
        <div class="col-lg-8">
            <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Rincian Produk yang Dipesan</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="text-muted small text-uppercase">
                            <tr>
                                <th>Item Produk</th>
                                <th>Harga Satuan</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $item->product_name }}</div>
                                        <div class="small text-muted font-monospace">SKU: {{ $item->sku }}</div>
                                        <div class="d-flex gap-2 mt-1">
                                            <span class="badge bg-light text-dark border">{{ $item->size }}</span>
                                            <span class="badge bg-light text-dark border">{{ $item->color }}</span>
                                        </div>
                                    </td>
                                    <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                    <td class="text-center fw-bold">{{ $item->quantity }} pcs</td>
                                    <td class="text-end fw-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-top">
                            <tr>
                                <td colspan="3" class="text-end text-muted small">Subtotal Produk:</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end text-muted small">Biaya Pengiriman ({{ $order->shipping_courier }}):</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
                            </tr>
                            @if($order->discount_amount > 0)
                                <tr>
                                    <td colspan="3" class="text-end text-success small">Diskon:</td>
                                    <td class="text-end text-success fw-semibold">-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            <tr class="fs-5">
                                <td colspan="3" class="text-end fw-bold">Total Pembayaran:</td>
                                <td class="text-end fw-extrabold" style="color: var(--iv-sage-dark);">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Status History Timeline -->
            <div class="bg-white rounded-4 border shadow-sm p-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Histori & Jejak Pesanan</h5>
                <div class="d-flex flex-column gap-3">
                    @forelse($order->statusHistories as $history)
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle bg-light border p-2 text-primary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                <i class="bi bi-clock-history"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold small text-dark">{{ $history->comment }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    {{ $history->created_at->format('d M Y, H:i') }} WIB
                                    @if($history->user)
                                        • Oleh: {{ $history->user->name }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">Pesanan baru dibuat dan menunggu pembayaran.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Shipping & Payment Details Sidebar -->
        <div class="col-lg-4">
            <!-- Shipping Information -->
            <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                    <i class="bi bi-truck text-primary"></i> Pengiriman & Kurir
                </h6>
                <div class="mb-2">
                    <span class="text-muted small">Penerima:</span>
                    <div class="fw-bold">{{ $order->customer_name }}</div>
                    <div class="small text-muted">{{ $order->customer_phone }}</div>
                </div>

                <div class="mb-3">
                    <span class="text-muted small">Alamat Tujuan:</span>
                    <div class="small text-dark">{{ $order->full_shipping_address }}</div>
                </div>

                <div class="mb-2">
                    <span class="text-muted small">Layanan Kurir:</span>
                    <div class="fw-semibold small">{{ $order->shipping_courier }}</div>
                </div>

                @if($order->shipment && $order->shipment->tracking_number)
                    <div class="p-2 bg-light rounded-3 border mt-2">
                        <span class="text-muted" style="font-size: 0.72rem;">Nomor Resi Pelacakan:</span>
                        <div class="fw-bold font-monospace text-primary fs-6">{{ $order->shipment->tracking_number }}</div>
                        <div class="small text-muted mt-1">Status Pengiriman: <span class="fw-semibold text-dark">{{ $order->shipment->status_label }}</span></div>
                    </div>
                @else
                    <div class="badge bg-light text-muted border py-2 w-100 mt-2">
                        Resi kurir akan diinput setelah paket di-pickup
                    </div>
                @endif
            </div>

            <!-- Payment Details Card -->
            <div class="bg-white rounded-4 border shadow-sm p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                    <i class="bi bi-credit-card text-success"></i> Informasi Pembayaran Midtrans
                </h6>

                @if($order->payment)
                    <div class="d-flex flex-column gap-2 small">
                        <div>
                            <span class="text-muted">Metode:</span>
                            <div class="fw-bold">{{ $order->payment->payment_channel_display }}</div>
                        </div>

                        @if($order->payment->va_number)
                            <div>
                                <span class="text-muted">Nomor Virtual Account:</span>
                                <div class="fw-bold font-monospace fs-6 text-primary">{{ $order->payment->va_number }}</div>
                            </div>
                        @endif

                        <div>
                            <span class="text-muted">Nominal Tagihan:</span>
                            <div class="fw-bold text-dark">Rp {{ number_format($order->payment->gross_amount, 0, ',', '.') }}</div>
                        </div>

                        <div>
                            <span class="text-muted">Status Transaksi:</span>
                            <div>
                                <span class="badge {{ $order->payment_status_badge_class }}">
                                    {{ strtoupper($order->payment->transaction_status) }}
                                </span>
                            </div>
                        </div>

                        @if($order->payment->settlement_time)
                            <div>
                                <span class="text-muted">Waktu Lunas:</span>
                                <div class="text-dark">{{ $order->payment->settlement_time->format('d M Y, H:i') }} WIB</div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="text-muted small">Belum ada detail pembayaran yang tercatat.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
