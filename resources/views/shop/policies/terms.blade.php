@extends('layouts.shop')

@section('title', 'Syarat & Ketentuan | It\'s Vow')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="bg-white rounded-5 border shadow-sm p-4 p-md-5">
                <div class="mb-4 pb-3 border-bottom">
                    <span class="badge px-3 py-2 rounded-pill small mb-2" style="background-color: var(--iv-cream); color: var(--iv-sage-dark);">
                        <i class="bi bi-file-earmark-text me-1"></i> Aturan Penggunaan
                    </span>
                    <h2 class="fw-bold mb-1">Syarat & Ketentuan Layanan</h2>
                    <p class="text-muted small">Berlaku untuk seluruh transaksi di platform It's Vow</p>
                </div>

                <div class="content lh-lg text-secondary">
                    <h5 class="fw-bold text-dark mt-4">1. Ketentuan Umum</h5>
                    <p>
                        Dengan mengakses dan bertransaksi di website <strong>It's Vow</strong>, Anda menyetujui seluruh syarat dan ketentuan yang berlaku. Kami berhak memperbarui ketentuan ini sewaktu-waktu demi peningkatan mutu layanan.
                    </p>

                    <h5 class="fw-bold text-dark mt-4">2. Akun & Keamanan</h5>
                    <p>
                        Pelanggan bertanggung jawab penuh untuk menjaga kerahasiaan kata sandi akunnya. Penggunaan fitur login Google tunduk pada kebijakan autentikasi OAuth Google dan kepemilikan akun email yang sah.
                    </p>

                    <h5 class="fw-bold text-dark mt-4">3. Persediaan, Harga & Pemesanan</h5>
                    <ul>
                        <li>Setiap item pakaian memiliki spesifikasi ukuran (Size) dan warna (Color) dengan SKU terikat pada inventaris fisik.</li>
                        <li>Saat checkout dilakukan, sistem melakukan <strong>reservasi stok sementara</strong> selama 60 menit. Jika pembayaran tidak diselesaikan dalam batas waktu tersebut, sistem secara otomatis membatalkan pesanan dan mengembalikan reservasi stok ke persediaan umum.</li>
                        <li>Harga produk yang berlaku adalah harga yang tertera saat pesanan dibuat dan dihitung ulang oleh backend sistem.</li>
                    </ul>

                    <h5 class="fw-bold text-dark mt-4">4. Pembayaran</h5>
                    <p>
                        Pembayaran diproses melalui payment gateway terlisensi <strong>Midtrans</strong> menggunakan metode Virtual Account, QRIS, e-Wallet, atau Kartu Kredit. Pembayaran hanya dinyatakan sah setelah sistem menerima konfirmasi terverifikasi (*settlement*) dari Midtrans.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
