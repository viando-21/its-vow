@extends('layouts.admin')

@section('page_title', 'Kelola Pesanan & Transaksi')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1">Pesanan Toko Online & Pemenuhan</h4>
        <p class="text-muted small mb-0">Kelola status pembayaran Midtrans, input resi pengiriman kurir, dan pantau pengiriman pelanggan.</p>
    </div>
</div>

<!-- Filters Card -->
<div class="bg-white rounded-4 border shadow-sm p-3 mb-4">
    <form action="{{ route('admin.orders.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari No. Order, nama, email...">
            </div>
        </div>

        <div class="col-md-3">
            <select name="payment_status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status Pembayaran</option>
                <option value="pending" {{ request('payment_status') === 'pending' ? 'selected' : '' }}>Menunggu Bayar</option>
                <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Lunas (Paid)</option>
                <option value="failed" {{ request('payment_status') === 'failed' ? 'selected' : '' }}>Gagal (Failed)</option>
                <option value="expired" {{ request('payment_status') === 'expired' ? 'selected' : '' }}>Kedaluwarsa (Expired)</option>
                <option value="cancelled" {{ request('payment_status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        <div class="col-md-3">
            <select name="fulfillment_status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status Pemenuhan</option>
                <option value="unpaid" {{ request('fulfillment_status') === 'unpaid' ? 'selected' : '' }}>Belum Bayar</option>
                <option value="awaiting_processing" {{ request('fulfillment_status') === 'awaiting_processing' ? 'selected' : '' }}>Menunggu Diproses</option>
                <option value="processing" {{ request('fulfillment_status') === 'processing' ? 'selected' : '' }}>Sedang Diproses Packing</option>
                <option value="shipped" {{ request('fulfillment_status') === 'shipped' ? 'selected' : '' }}>Sedang Dikirim</option>
                <option value="completed" {{ request('fulfillment_status') === 'completed' ? 'selected' : '' }}>Selesai Terkirim</option>
                <option value="cancelled" {{ request('fulfillment_status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-vow w-100">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Orders Table -->
<div class="bg-white rounded-4 border shadow-sm p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="text-muted small text-uppercase">
                <tr>
                    <th>Nomor Pesanan</th>
                    <th>Waktu Masuk</th>
                    <th>Pelanggan</th>
                    <th>Rincian Item</th>
                    <th>Total Nilai (Rp)</th>
                    <th>Status Bayar</th>
                    <th>Status Pemenuhan</th>
                    <th>Resi / Kurir</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="font-monospace fw-bold small text-dark">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-decoration-none text-dark">
                                #{{ $order->order_number }}
                            </a>
                        </td>
                        <td>
                            <div class="small text-dark">{{ $order->created_at->format('d/m/Y') }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $order->created_at->format('H:i') }} WIB</div>
                        </td>
                        <td>
                            <div class="fw-semibold small text-dark">{{ $order->customer_name }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $order->customer_phone }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">
                                {{ $order->items->sum('quantity') }} unit ({{ $order->items->count() }} SKU)
                            </span>
                        </td>
                        <td class="fw-bold" style="color: var(--iv-sage-dark);">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </td>
                        <td>
                            <span class="badge {{ $order->payment_status_badge_class }}">
                                {{ $order->payment_status_label }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $order->fulfillment_status_badge_class }}">
                                {{ $order->fulfillment_status_label }}
                            </span>
                        </td>
                        <td>
                            @if($order->shipment && $order->shipment->tracking_number)
                                <div class="font-monospace small fw-bold text-primary">{{ $order->shipment->tracking_number }}</div>
                                <div class="text-muted" style="font-size: 0.7rem;">{{ $order->shipment->courier_name }}</div>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-vow py-1 px-3">
                                Kelola Pesanan <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            Belum ada pesanan yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 d-flex justify-content-center">
        {{ $orders->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
