@extends('layouts.shop')

@section('title', 'Pembayaran Midtrans #' . $order->order_number . " | It's Vow")

@push('styles')
<!-- Midtrans Snap JS SDK -->
<script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
@endpush

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">
            <div class="surface-card p-4 p-md-5 text-center">
                <!-- Status Icon -->
                <div class="rounded d-inline-flex p-3 mb-3" style="background-color: var(--iv-cream); color: var(--iv-teal);">
                    <i class="bi bi-wallet2 fs-2" aria-hidden="true"></i>
                </div>

                <div class="mb-2"><span class="badge badge-vow-sage text-uppercase fw-bold">Midtrans Payment Gateway</span></div>
                <h1 class="h3 fw-bold mb-1">Selesaikan Pembayaran</h1>
                <p class="text-muted small mb-4">
                    Pesanan Anda telah kami terima dan stok barang telah direservasi secara aman.
                </p>

                <!-- Order Detail Summary Box -->
                <div class="p-3 rounded-4 bg-light border text-start mb-4">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Nomor Pesanan:</span>
                        <span class="fw-bold font-monospace">#{{ $order->order_number }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Penerima:</span>
                        <span class="fw-semibold">{{ $order->customer_name }} ({{ $order->customer_phone }})</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Total Tagihan:</span>
                        <span class="fs-5 fw-extrabold text-success">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </span>
                    </div>
                    @if($order->reserved_until)
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                            <span class="text-muted"><i class="bi bi-clock-history me-1"></i> Batas Waktu Reservasi:</span>
                            <span class="badge bg-warning text-dark">{{ $order->reserved_until->format('H:i') }} WIB ({{ $order->reserved_until->diffForHumans() }})</span>
                        </div>
                    @endif
                </div>

                @if($order->isPaid())
                    <div class="alert alert-success rounded-4 d-flex align-items-center gap-2 mb-4">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                        <div class="text-start">
                            <div class="fw-bold">Pembayaran Telah Dikonfirmasi Lunas!</div>
                            <div class="small">Pesanan Anda sedang diteruskan ke tim toko untuk dipersiapkan.</div>
                        </div>
                    </div>
                    <a href="{{ route('orders.show', $order) }}" class="btn btn-primary-vow px-4 py-2">
                        Lihat Status Pesanan
                    </a>
                @else
                    <div id="paymentFeedback" class="alert {{ !empty($paymentError) ? 'alert-warning' : 'd-none' }} rounded-4 text-start small mb-3" role="alert">
                        {{ $paymentError ?? '' }}
                    </div>

                    @if(!empty($paymentError) || !$order->payment?->midtrans_snap_token)
                        <div class="d-grid gap-2 mb-4">
                            <a href="{{ route('orders.payment', $order) }}" class="btn btn-primary-vow py-3 fw-bold">
                                <i class="bi bi-arrow-clockwise me-1"></i> Muat Ulang Halaman Pembayaran
                            </a>
                            <button type="button" id="checkStatusBtn" class="btn btn-outline-vow py-2 small d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-arrow-clockwise"></i>
                                <span>Cek Status Pembayaran (Refresh)</span>
                            </button>
                        </div>
                    @else
                        <!-- Snap Action Button -->
                        <div class="d-grid gap-3 mb-4">
                            <button type="button" id="payButton" class="btn btn-primary-vow py-3 fs-6 d-flex align-items-center justify-content-center gap-2 shadow">
                                <i class="bi bi-shield-lock-fill fs-5"></i>
                                <span class="fw-bold">Buka Jendela Pembayaran Midtrans</span>
                            </button>

                            <button type="button" id="checkStatusBtn" class="btn btn-outline-vow py-2 small d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-arrow-clockwise"></i>
                                <span>Cek Status Pembayaran (Refresh)</span>
                            </button>
                        </div>
                    @endif

                    @if(!config('services.midtrans.is_production'))
                        <!-- Sandbox Testing Help Box -->
                        <div class="p-3 rounded-4 border text-start small text-muted" style="background-color: var(--iv-cream);">
                            <div class="fw-bold text-dark mb-1">
                                <i class="bi bi-info-circle-fill text-primary me-1"></i> Petunjuk Pengujian Sandbox:
                            </div>
                            <ul class="mb-0 ps-3">
                                <li>Klik tombol <strong>Buka Jendela Pembayaran Midtrans</strong> di atas.</li>
                                <li>Pilih salah satu metode: <strong>BCA/BNI/BRI Virtual Account</strong> atau <strong>QRIS</strong>.</li>
                                <li>Gunakan Simulator Midtrans di <a href="https://simulator.sandbox.midtrans.com" target="_blank" rel="noopener noreferrer" class="fw-bold text-primary">simulator.sandbox.midtrans.com</a> untuk menyelesaikan pembayaran tes.</li>
                                <li>Webhook sistem akan secara otomatis memverifikasi signature, mengubah status menjadi <strong>Lunas (Paid)</strong>, dan mengurangi stok persediaan secara aman.</li>
                            </ul>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const snapToken = @json($order->payment?->midtrans_snap_token ?? '');
        const payButton = document.getElementById('payButton');
        const checkStatusBtn = document.getElementById('checkStatusBtn');
        const feedbackEl = document.getElementById('paymentFeedback');

        function showFeedback(message, level) {
            if (!feedbackEl) return;
            feedbackEl.className = 'alert alert-' + level + ' rounded-4 text-start small mb-3';
            feedbackEl.textContent = message;
        }

        if (payButton && snapToken) {
            payButton.addEventListener('click', function () {
                if (typeof window.snap === 'undefined') {
                    showFeedback('SDK Midtrans sedang dimuat atau koneksi terhambat. Silakan muat ulang halaman dan coba kembali.', 'warning');
                    return;
                }

                payButton.disabled = true;

                window.snap.pay(snapToken, {
                    onSuccess: function () {
                        window.location.href = "{{ route('orders.show', $order) }}?payment_result=success";
                    },
                    onPending: function () {
                        window.location.href = "{{ route('orders.show', $order) }}?payment_result=pending";
                    },
                    onError: function () {
                        payButton.disabled = false;
                        showFeedback('Pembayaran gagal atau dibatalkan. Silakan coba kembali.', 'danger');
                    },
                    onClose: function () {
                        payButton.disabled = false;
                        showFeedback('Jendela pembayaran ditutup sebelum transaksi selesai. Klik tombol bayar lagi jika ingin melanjutkan.', 'info');
                    }
                });
            });
        }

        if (checkStatusBtn) {
            const defaultBtnHtml = '<i class="bi bi-arrow-clockwise me-1"></i> Cek Status Pembayaran (Refresh)';
            checkStatusBtn.addEventListener('click', function () {
                checkStatusBtn.disabled = true;
                checkStatusBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memeriksa...';

                fetch("{{ route('orders.status', $order) }}", { headers: { 'Accept': 'application/json' } })
                    .then(res => {
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.json();
                    })
                    .then(data => {
                        if (data.is_paid) {
                            showFeedback('Pembayaran berhasil terkonfirmasi lunas. Mengarahkan ke detail pesanan...', 'success');
                            window.location.href = "{{ route('orders.show', $order) }}";
                        } else {
                            showFeedback('Status saat ini: ' + (data.payment_status_label || 'Menunggu Pembayaran') + '. Belum ada pembayaran masuk.', 'info');
                            checkStatusBtn.disabled = false;
                            checkStatusBtn.innerHTML = defaultBtnHtml;
                        }
                    })
                    .catch(() => {
                        showFeedback('Terjadi kesalahan saat memeriksa status pembayaran. Silakan coba lagi.', 'danger');
                        checkStatusBtn.disabled = false;
                        checkStatusBtn.innerHTML = defaultBtnHtml;
                    });
            });
        }
    })();
</script>
@endpush
