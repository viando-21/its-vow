@extends('layouts.shop')

@section('title', 'Kebijakan Pembatalan & Pengembalian | It\'s Vow')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="bg-white rounded-5 border shadow-sm p-4 p-md-5">
                <div class="mb-4 pb-3 border-bottom">
                    <span class="badge px-3 py-2 rounded-pill small mb-2" style="background-color: var(--iv-cream); color: var(--iv-sage-dark);">
                        <i class="bi bi-arrow-return-left me-1"></i> Retur & Garansi
                    </span>
                    <h2 class="fw-bold mb-1">Kebijakan Pembatalan & Pengembalian</h2>
                    <p class="text-muted small">Ketentuan penukaran ukuran, cacat produksi, dan pembatalan</p>
                </div>

                <div class="content lh-lg text-secondary">
                    <h5 class="fw-bold text-dark mt-4">1. Pembatalan Pesanan Belum Dibayar</h5>
                    <p>
                        Pelanggan dapat membatalkan pesanan yang berstatus <em>Menunggu Pembayaran</em> kapan saja melalui tombol "Batalkan Pesanan" di halaman detail pesanan. Seluruh reservasi unit stok akan segera dilepaskan kembali secara otomatis.
                    </p>

                    <h5 class="fw-bold text-dark mt-4">2. Syarat Retur & Penukaran Ukuran</h5>
                    <p>
                        Kami ingin memastikan si kecil mendapatkan ukuran pakaian yang paling pas dan nyaman. Penukaran ukuran (*size exchange*) dilayani dengan ketentuan:
                    </p>
                    <ul>
                        <li>Konfirmasi diajukan maksimal <strong>3 hari kalender</strong> sejak paket diterima (berdasarkan status kurir).</li>
                        <li>Produk dalam kondisi baru, belum dicuci, tidak terkena bau parfum, dan tag label asli masih terpasang utuh.</li>
                        <li>Stok ukuran pengganti masih tersedia di sistem inventaris It's Vow.</li>
                    </ul>

                    <h5 class="fw-bold text-dark mt-4">3. Klaim Kerusakan / Cacat Produksi</h5>
                    <p>
                        Jika produk yang diterima mengalami cacat jahitan atau kain robek, kami memberikan <strong>garansi penggantian unit baru 100%</strong> beserta penggantian ongkos kirim. Pelanggan wajib menyertakan video unboxing utuh saat mengajukan klaim ke WhatsApp Customer Care: <strong>+62 888-0270-6779 (Salsabilla)</strong>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
