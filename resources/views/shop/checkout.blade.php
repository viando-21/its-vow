@extends('layouts.shop')

@section('title', "Checkout Pengiriman | It's Vow")

@section('content')
<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('cart.index') }}" class="text-decoration-none text-muted">Keranjang</a></li>
                <li class="breadcrumb-item active" aria-current="page">Checkout</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4">
    <div class="mb-4">
        <h1 class="h2 fw-bold mb-1">Konfirmasi & Checkout Pesanan</h1>
        <p class="text-muted small">Lengkapi informasi pengiriman untuk memproses reservasi stok dan pembayaran Midtrans.</p>
    </div>

    <form action="{{ route('checkout.process') }}" method="POST" id="checkoutForm">
        @csrf
        <div class="row g-4">
            <!-- Left Column: Shipping Details Form -->
            <div class="col-lg-7">
                <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                        <i class="bi bi-geo-alt text-success"></i> Informasi Penerima & Pengiriman
                    </h5>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="checkoutName" class="form-label small fw-bold">Nama Lengkap Penerima <span class="text-danger">*</span></label>
                            <input type="text" id="checkoutName" name="customer_name" maxlength="100" class="form-control" value="{{ old('customer_name', $user->name ?? $defaultAddress->recipient_name ?? '') }}" required placeholder="Nama penerima">
                        </div>

                        <div class="col-md-6">
                            <label for="checkoutPhone" class="form-label small fw-bold">Nomor WhatsApp / HP (Hanya Angka) <span class="text-danger">*</span></label>
                            <input type="tel" id="checkoutPhone" name="customer_phone" inputmode="numeric" pattern="[0-9]+" minlength="8" maxlength="20" class="form-control" value="{{ old('customer_phone', $user->phone ?? $defaultAddress->phone_number ?? '') }}" required placeholder="08123456789">
                        </div>

                        <div class="col-12">
                            <label for="checkoutEmail" class="form-label small fw-bold">Email Konfirmasi <span class="text-danger">*</span></label>
                            <input type="email" id="checkoutEmail" name="customer_email" maxlength="255" class="form-control" value="{{ old('customer_email', $user->email ?? '') }}" required placeholder="email@anda.com">
                        </div>

                        <div class="col-12">
                            <label for="checkoutAddress" class="form-label small fw-bold">Alamat Lengkap (Maks. 255 karakter) <span class="text-danger">*</span></label>
                            <textarea id="checkoutAddress" name="shipping_address" rows="3" maxlength="255" class="form-control" required placeholder="Nama jalan, nomor rumah, RT/RW">{{ old('shipping_address', $defaultAddress->address_line ?? '') }}</textarea>
                        </div>

                        <div class="col-md-6">
                            <label for="checkoutProvince" class="form-label small fw-bold">Provinsi <span class="text-danger">*</span></label>
                            <input type="text" id="checkoutProvince" name="shipping_province" maxlength="100" class="form-control" value="{{ old('shipping_province', $defaultAddress->province ?? 'DI Yogyakarta') }}" required placeholder="DI Yogyakarta">
                        </div>

                        <div class="col-md-6">
                            <label for="checkoutCity" class="form-label small fw-bold">Kota / Kabupaten <span class="text-danger">*</span></label>
                            <input type="text" id="checkoutCity" name="shipping_city" maxlength="100" class="form-control" value="{{ old('shipping_city', $defaultAddress->city ?? 'Sleman') }}" required placeholder="Sleman">
                        </div>

                        <div class="col-md-6">
                            <label for="checkoutDistrict" class="form-label small fw-bold">Kecamatan</label>
                            <input type="text" id="checkoutDistrict" name="shipping_district" maxlength="100" class="form-control" value="{{ old('shipping_district', $defaultAddress->district ?? '') }}" placeholder="Ngemplak">
                        </div>

                        <div class="col-md-6">
                            <label for="checkoutPostal" class="form-label small fw-bold">Kode Pos <span class="text-danger">*</span></label>
                            <input type="text" id="checkoutPostal" name="shipping_postal_code" inputmode="numeric" pattern="[0-9]+" maxlength="10" class="form-control" value="{{ old('shipping_postal_code', $defaultAddress->postal_code ?? '55584') }}" required placeholder="55584">
                        </div>

                        <div class="col-12">
                            <label for="checkoutNotes" class="form-label small fw-bold">Catatan untuk Penjual / Kurir</label>
                            <input type="text" id="checkoutNotes" name="order_notes" maxlength="500" class="form-control" value="{{ old('order_notes') }}" placeholder="Catatan pengemasan atau pengiriman (opsional)">
                        </div>

                        @auth
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_address" value="1" id="saveAddressCheck" checked>
                                    <label class="form-check-label small" for="saveAddressCheck">
                                        Simpan alamat ini sebagai alamat pengiriman utama akun saya
                                    </label>
                                </div>
                            </div>
                        @endauth
                    </div>
                </div>

                <!-- Shipping Method Selection -->
                <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2">
                        <i class="bi bi-truck text-primary"></i> Pilihan Pengiriman
                    </h5>

                    <div class="d-flex flex-column gap-3">
                        @foreach($shippingOptions as $index => $option)
                            <label class="p-3 border rounded-3 d-flex align-items-center justify-content-between cursor-pointer shipping-option-card {{ $index === 0 ? 'border-success bg-light' : '' }}" style="cursor: pointer;">
                                <div class="d-flex align-items-center gap-3">
                                    <input type="radio" name="shipping_courier" value="{{ $option['name'] }}" data-cost="{{ $option['cost'] }}" class="form-check-input mt-0 shipping-radio" {{ $index === 0 ? 'checked' : '' }}>
                                    <div>
                                        <div class="fw-bold">{{ $option['name'] }}</div>
                                        <div class="text-muted small">Asuransi pengiriman & resi otomatis</div>
                                    </div>
                                </div>
                                <div class="fw-bold text-dark fs-6">
                                    Rp {{ number_format($option['cost'], 0, ',', '.') }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Summary & Payment Gateway -->
            <div class="col-lg-5">
                <div class="bg-white rounded-4 border shadow-sm p-4 sticky-top" style="top: 90px;">
                    <h5 class="fw-bold mb-3 pb-2 border-bottom">Ringkasan Pesanan ({{ $cart->total_items_count }} Item)</h5>

                    <!-- Items snapshot preview -->
                    <div class="d-flex flex-column gap-3 mb-4 pe-1 overflow-auto" style="max-height: 260px;">
                        @foreach($cart->items as $item)
                            @php
                                $variant = $item->productVariant;
                                $product = $variant->product;
                            @endphp
                            <div class="d-flex align-items-center gap-3 pb-2 border-bottom">
                                <img src="{{ $product->primary_image_url }}" alt="{{ $product->name }}" class="rounded-2 border" style="width: 52px; height: 52px; object-fit: cover;">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold small text-truncate" style="max-width: 200px;">{{ $product->name }}</div>
                                    <div class="small text-muted font-monospace" style="font-size: 0.72rem;">{{ $variant->sku }}</div>
                                    <div class="small text-muted">{{ $variant->size }} / {{ $variant->color }} &times; {{ $item->quantity }}</div>
                                </div>
                                <div class="text-end fw-bold small">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Cost Breakdown -->
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Subtotal Produk:</span>
                        <span class="fw-bold">Rp {{ number_format($cart->total_amount, 0, ',', '.') }}</span>
                    </div>

                    @php
                        $initialShippingCost = $shippingOptions[0]['cost'] ?? 20000;
                    @endphp
                    <div class="d-flex justify-content-between mb-3 small">
                        <span class="text-muted">Biaya Pengiriman:</span>
                        <span id="shippingCostLabel" class="fw-bold">Rp {{ number_format($initialShippingCost, 0, ',', '.') }}</span>
                    </div>

                    <div class="border-top pt-3 mb-4 d-flex justify-content-between align-items-baseline">
                        <span class="fw-bold fs-6">Total Pembayaran:</span>
                        <span id="grandTotalLabel" class="fs-4 fw-extrabold" style="color: var(--iv-teal);">
                            Rp {{ number_format($cart->total_amount + $initialShippingCost, 0, ',', '.') }}
                        </span>
                    </div>

                    <!-- Midtrans Gateway badge -->
                    <div class="p-3 rounded-3 bg-light border mb-4 small text-muted">
                        <div class="d-flex align-items-center gap-2 text-dark fw-bold mb-1">
                            <i class="bi bi-shield-check text-success"></i> Midtrans Payment Gateway
                        </div>
                        Setelah klik "Buat Pesanan & Bayar", popup pembayaran Midtrans Snap akan terbuka. Anda dapat memilih Virtual Account (BCA, BNI, BRI, Mandiri), QRIS, atau E-Wallet.
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary-vow py-3 d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-lock-fill"></i>
                            <span class="fw-bold">Buat Pesanan & Bayar Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const checkoutForm = document.getElementById('checkoutForm');
        const subtotal = {{ (float) $cart->total_amount }};
        const shippingRadios = document.querySelectorAll('.shipping-radio');
        const shippingCostLabel = document.getElementById('shippingCostLabel');
        const grandTotalLabel = document.getElementById('grandTotalLabel');
        const optionCards = document.querySelectorAll('.shipping-option-card');

        function formatRupiah(num) {
            return 'Rp ' + num.toLocaleString('id-ID');
        }

        shippingRadios.forEach((radio, index) => {
            radio.addEventListener('change', () => {
                const parsedCost = parseInt(radio.getAttribute('data-cost'), 10);
                const cost = Number.isNaN(parsedCost) ? 20000 : parsedCost;
                const grandTotal = subtotal + cost;

                if (shippingCostLabel) shippingCostLabel.textContent = formatRupiah(cost);
                if (grandTotalLabel) grandTotalLabel.textContent = formatRupiah(grandTotal);

                optionCards.forEach(card => card.classList.remove('border-success', 'bg-light'));
                if (optionCards[index]) {
                    optionCards[index].classList.add('border-success', 'bg-light');
                }
            });
        });

        checkoutForm?.addEventListener('submit', () => {
            const submitBtn = checkoutForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Memproses Pesanan...';
            }
        });
    })();
</script>
@endpush
