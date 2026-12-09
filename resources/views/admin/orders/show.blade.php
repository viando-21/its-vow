@extends('layouts.admin')

@section('page_title', 'Kelola Pesanan #' . $order->order_number)

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-dark font-monospace fs-6">#{{ $order->order_number }}</span>
            <span class="badge {{ $order->payment_status_badge_class }} fs-6">{{ $order->payment_status_label }}</span>
            <span class="badge {{ $order->fulfillment_status_badge_class }} fs-6">{{ $order->fulfillment_status_label }}</span>
        </div>
        <h4 class="fw-bold mb-0">Pesanan dari {{ $order->customer_name }}</h4>
        <div class="text-muted small">
            Dibuat: {{ $order->created_at->format('d F Y, H:i') }} WIB • Lokasi Toko: {{ $order->warehouse->name }}
        </div>
    </div>
    <div class="d-flex gap-2">
        <form action="{{ route('admin.orders.sync_midtrans', $order) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                <i class="bi bi-arrow-repeat"></i>
                <span>Sinkronkan Midtrans</span>
            </button>
        </form>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Ordered Items & Margin Breakdown -->
    <div class="col-lg-8">
        <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Snapshot Produk & Analisis Margin Laba Kotor</h5>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="text-muted small text-uppercase">
                        <tr>
                            <th>SKU & Produk</th>
                            <th>Ukuran/Warna</th>
                            <th>Harga Jual</th>
                            <th>HPP Modal</th>
                            <th class="text-center">Qty</th>
                            <th>Subtotal</th>
                            <th class="text-end">Laba Kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalCogs = 0;
                            $totalProfit = 0;
                        @endphp
                        @foreach($order->items as $item)
                            @php
                                $cogs = (float) $item->cost_price * $item->quantity;
                                $profit = (float) $item->subtotal - $cogs;
                                $totalCogs += $cogs;
                                $totalProfit += $profit;
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-monospace small fw-bold text-dark">{{ $item->sku }}</div>
                                    <div class="fw-semibold small">{{ $item->product_name }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $item->size }}</span>
                                    <span class="badge bg-light text-dark border">{{ $item->color }}</span>
                                </td>
                                <td class="small">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                <td class="small text-muted">Rp {{ number_format($item->cost_price, 0, ',', '.') }}</td>
                                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                <td class="fw-bold small">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                <td class="text-end fw-bold text-success small">
                                    +Rp {{ number_format($profit, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-top">
                        <tr>
                            <td colspan="5" class="text-end text-muted small">Subtotal Produk:</td>
                            <td class="fw-bold">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-success">+Rp {{ number_format($totalProfit, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="5" class="text-end text-muted small">Total Biaya Pokok (HPP Modal):</td>
                            <td colspan="2" class="text-danger fw-semibold">Rp {{ number_format($totalCogs, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="5" class="text-end text-muted small">Biaya Pengiriman ({{ $order->shipping_courier }}):</td>
                            <td colspan="2" class="fw-semibold">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="fs-5">
                            <td colspan="5" class="text-end fw-bold">Total Pembayaran Pelanggan:</td>
                            <td colspan="2" class="fw-extrabold" style="color: var(--iv-sage-dark);">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Order Status History Log -->
        <div class="bg-white rounded-4 border shadow-sm p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom">Audit Trail Histori Status Pesanan</h5>
            <div class="d-flex flex-column gap-3">
                @forelse($order->statusHistories as $h)
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle bg-light border p-2 text-primary d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div>
                            <div class="fw-bold small text-dark">{{ $h->comment }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                {{ $h->created_at->format('d/m/Y H:i') }} WIB • Oleh: {{ $h->user->name ?? 'Midtrans Webhook / Sistem' }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small">Belum ada catatan histori status tambahan.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Column: Fulfillment Workflow & Midtrans Details -->
    <div class="col-lg-4">
        <!-- Fulfillment Workflow Form -->
        <div class="surface-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-box-seam" style="color: var(--iv-teal);" aria-hidden="true"></i> Pemenuhan & Pengiriman
            </h2>

            @if(!$order->isPaid())
                <div class="alert alert-warning border small mb-3">
                    Pembayaran pesanan ini berstatus <strong>{{ $order->payment_status_label }}</strong>. Status pemenuhan hanya dapat dilanjutkan setelah pembayaran terkonfirmasi lunas.
                </div>
            @endif

            <form action="{{ route('admin.orders.fulfillment', $order) }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="mb-3">
                    <label for="fulfillStatusSelect" class="form-label small fw-bold">Status Pemenuhan</label>
                    <select id="fulfillStatusSelect" name="fulfillment_status" class="form-select" required>
                        <option value="awaiting_processing" {{ $order->fulfillment_status === 'awaiting_processing' ? 'selected' : '' }}>Menunggu Diproses</option>
                        <option value="processing" {{ $order->fulfillment_status === 'processing' ? 'selected' : '' }}>Sedang Diproses (Packing)</option>
                        <option value="shipped" {{ $order->fulfillment_status === 'shipped' ? 'selected' : '' }}>Sedang Dikirim (Shipped)</option>
                        <option value="completed" {{ $order->fulfillment_status === 'completed' ? 'selected' : '' }}>Selesai (Completed)</option>
                        <option value="cancelled" {{ $order->fulfillment_status === 'cancelled' ? 'selected' : '' }}>Batalkan Pesanan</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="shippingCostInput" class="form-label small fw-bold">Biaya Pengiriman (Rp, Bilangan Bulat &ge; 0)</label>
                    <input type="number" id="shippingCostInput" name="shipping_cost" min="0" step="1" value="{{ old('shipping_cost', (int) $order->shipping_cost) }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="courierNameInput" class="form-label small fw-bold">Nama Ekspedisi / Kurir</label>
                    <input type="text" id="courierNameInput" name="courier_name" maxlength="100" value="{{ old('courier_name', $order->shipment->courier_name ?? $order->shipping_courier) }}" class="form-control" placeholder="Contoh: JNE Reguler / SiCepat">
                </div>

                <div class="mb-3">
                    <label for="trackingNumberInput" class="form-label small fw-bold">Nomor Resi Pengiriman (Maks. 50 karakter)</label>
                    <input type="text" id="trackingNumberInput" name="tracking_number" maxlength="50" value="{{ old('tracking_number', $order->shipment->tracking_number ?? '') }}" class="form-control font-monospace text-uppercase" placeholder="Contoh: JNE09283741928">
                </div>

                <div class="mb-3">
                    <label for="adminNotesInput" class="form-label small fw-bold">Catatan Pemenuhan</label>
                    <textarea id="adminNotesInput" name="admin_notes" rows="2" maxlength="500" class="form-control" placeholder="Catatan internal pengemasan...">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary-vow btn-sm">
                        Perbarui Status Pemenuhan
                    </button>
                </div>
            </form>
        </div>

        <!-- Midtrans Payment Details -->
        <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-shield-check text-success"></i> Transaksi Midtrans
            </h5>

            @if($order->payment)
                <div class="d-flex flex-column gap-2 small">
                    <div>
                        <span class="text-muted">Metode Pembayaran:</span>
                        <div class="fw-bold">{{ $order->payment->payment_channel_display }}</div>
                    </div>

                    @if($order->payment->midtrans_transaction_id)
                        <div>
                            <span class="text-muted">ID Transaksi Midtrans:</span>
                            <div class="font-monospace text-dark">{{ $order->payment->midtrans_transaction_id }}</div>
                        </div>
                    @endif

                    @if($order->payment->va_number)
                        <div>
                            <span class="text-muted">Virtual Account:</span>
                            <div class="font-monospace fw-bold fs-6 text-primary">{{ $order->payment->va_number }}</div>
                        </div>
                    @endif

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
                            <div class="text-dark">{{ $order->payment->settlement_time->format('d/m/Y H:i') }} WIB</div>
                        </div>
                    @endif

                    <div class="pt-2 border-top">
                        <span class="text-muted">Pengurangan Stok Penjualan:</span>
                        <div>
                            @if($order->is_stock_deducted)
                                <span class="badge bg-success">Telah Dikurangi (Idempotent OK)</span>
                            @else
                                <span class="badge bg-warning text-dark">Belum Dikurangi (Menunggu Bayar)</span>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="text-muted small">Belum ada data pembayaran Midtrans.</div>
            @endif
        </div>

        <!-- Customer & Shipping Info -->
        <div class="bg-white rounded-4 border shadow-sm p-4">
            <h5 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                <i class="bi bi-person text-secondary"></i> Data Pelanggan
            </h5>
            <div class="small mb-2">
                <span class="text-muted">Nama:</span>
                <div class="fw-bold">{{ $order->customer_name }}</div>
            </div>
            <div class="small mb-2">
                <span class="text-muted">Kontak:</span>
                <div>{{ $order->customer_phone }} • {{ $order->customer_email }}</div>
            </div>
            <div class="small mb-2">
                <span class="text-muted">Alamat Tujuan:</span>
                <div>{{ $order->full_shipping_address }}</div>
            </div>
            @if($order->order_notes)
                <div class="p-2 bg-light rounded-3 border mt-2 small">
                    <span class="fw-bold text-muted" style="font-size: 0.72rem;">Catatan Pelanggan:</span>
                    <div>{{ $order->order_notes }}</div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
