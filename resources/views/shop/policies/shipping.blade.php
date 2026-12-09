@extends('layouts.shop')

@section('title', 'Kebijakan Pengiriman | It\'s Vow')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="bg-white rounded-5 border shadow-sm p-4 p-md-5">
                <div class="mb-4 pb-3 border-bottom">
                    <span class="badge px-3 py-2 rounded-pill small mb-2" style="background-color: var(--iv-cream); color: var(--iv-sage-dark);">
                        <i class="bi bi-truck me-1"></i> Pengiriman & Ekspedisi
                    </span>
                    <h2 class="fw-bold mb-1">Kebijakan Pengiriman</h2>
                    <p class="text-muted small">Informasi jadwal pengiriman, tarif, dan pelacakan resi</p>
                </div>

                <div class="content lh-lg text-secondary">
                    <h5 class="fw-bold text-dark mt-4">1. Waktu Operasional & Pemrosesan</h5>
                    <p>
                        Pesanan yang telah terverifikasi lunas sebelum pukul 15.00 WIB pada hari kerja (Senin - Sabtu) akan diproses dan dikemas pada hari yang sama. Pesanan di luar jam kerja atau hari libur nasional akan dikirim pada hari kerja berikutnya.
                    </p>

                    <h5 class="fw-bold text-dark mt-4">2. Mitra Kurir & Tarif Pengiriman</h5>
                    <p>
                        Kami bekerja sama dengan mitra kurir terpercaya (JNE, SiCepat, J&T). Saat ini It's Vow menyediakan skema tarif flat yang transparan:
                    </p>
                    <div class="table-responsive my-3">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Layanan</th>
                                    <th>Estimasi Waktu Tiba</th>
                                    <th>Tarif</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Layanan Reguler</strong> (JNE / SiCepat Reguler)</td>
                                    <td>2 - 3 Hari Kerja</td>
                                    <td>Rp 20.000</td>
                                </tr>
                                <tr>
                                    <td><strong>Layanan Kilat Express</strong> (SiCepat BEST / JNE YES)</td>
                                    <td>1 Hari Kerja</td>
                                    <td>Rp 35.000</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h5 class="fw-bold text-dark mt-4">3. Pelacakan Nomor Resi</h5>
                    <p>
                        Setelah pesanan diserahkan ke pihak kurir, administrator akan memperbarui status pengiriman dan menginput <strong>Nomor Resi / AWB</strong>. Pelanggan dapat memantau resi langsung melalui menu <a href="{{ route('orders.index') }}" class="text-decoration-none fw-bold" style="color: var(--iv-sage-dark);">Pesanan Saya</a> atau email notifikasi pengiriman.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
