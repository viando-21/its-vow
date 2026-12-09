@extends('layouts.shop')

@section('title', 'Kebijakan Privasi | It\'s Vow')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="bg-white rounded-5 border shadow-sm p-4 p-md-5">
                <div class="mb-4 pb-3 border-bottom">
                    <span class="badge px-3 py-2 rounded-pill small mb-2" style="background-color: var(--iv-cream); color: var(--iv-sage-dark);">
                        <i class="bi bi-shield-check me-1"></i> Kebijakan Resmi
                    </span>
                    <h2 class="fw-bold mb-1">Kebijakan Privasi</h2>
                    <p class="text-muted small">Terakhir diperbarui: 17 Oktober 2026</p>
                </div>

                <div class="content lh-lg text-secondary">
                    <h5 class="fw-bold text-dark mt-4">1. Informasi yang Kami Kumpulkan</h5>
                    <p>
                        Kami di <strong>It's Vow</strong> mengumpulkan informasi pribadi yang Anda berikan secara sukarela saat mendaftar akun, melakukan pemesanan, atau menggunakan fitur login Google. Informasi ini meliputi:
                    </p>
                    <ul>
                        <li>Nama lengkap dan data profil akun.</li>
                        <li>Alamat email dan nomor telepon / WhatsApp yang aktif.</li>
                        <li>Alamat pengiriman barang (provinsi, kota, kecamatan, kode pos).</li>
                        <li>Riwayat transaksi belanja dan data pelacakan pengiriman.</li>
                    </ul>

                    <h5 class="fw-bold text-dark mt-4">2. Penggunaan Informasi</h5>
                    <p>
                        Informasi yang kami kumpulkan digunakan secara eksklusif untuk:
                    </p>
                    <ul>
                        <li>Memproses pesanan pakaian anak dan memvalidasi pembayaran via Midtrans.</li>
                        <li>Mengatur pengiriman pesanan bersama mitra kurir logistik (JNE, SiCepat, dll).</li>
                        <li>Mengirimkan notifikasi status pemesanan, nomor resi pengiriman, serta pemulihan kata sandi.</li>
                        <li>Meningkatkan kualitas layanan dan pengalaman belanja di platform It's Vow.</li>
                    </ul>

                    <h5 class="fw-bold text-dark mt-4">3. Keamanan Data & Transaksi</h5>
                    <p>
                        Kami menerapkan standar enkripsi ketat (Bcrypt password hashing, HTTPS SSL, dan tokenisasi pembayaran Midtrans Snap). Kami <strong>tidak pernah</strong> menyimpan data nomor kartu kredit atau PIN perbankan pelanggan di server kami.
                    </p>

                    <h5 class="fw-bold text-dark mt-4">4. Hak Pengguna</h5>
                    <p>
                        Anda memiliki hak untuk melihat, memperbarui, atau meminta penonaktifan akun pribadi Anda dengan menghubungi layanan pelanggan kami melalui email <a href="mailto:privacy@itsvow.com" class="text-decoration-none fw-bold" style="color: var(--iv-sage-dark);">privacy@itsvow.com</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
