@extends('layouts.shop')

@section('title', "Hubungi Kami & Toko | Its Vow")

@section('content')
<div class="py-5 border-bottom bg-white">
    <div class="container py-2">
        <p class="small text-uppercase fw-semibold mb-2" style="color: var(--iv-teal); letter-spacing: 0.08em;">Customer Care</p>
        <h1 class="h2 fw-bold mb-2">Kontak & Toko Its Vow</h1>
        <p class="text-muted mb-0" style="max-width: 58ch;">
            Butuh konsultasi panduan ukuran atau informasi pesanan? Tim kami siap membantu Anda.
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="p-4 bg-white rounded-4 border shadow-sm text-center h-100">
                <div class="rounded-circle p-3 d-inline-flex mb-3" style="background-color: var(--iv-sage-light); color: var(--iv-sage-dark);">
                    <i class="bi bi-whatsapp fs-2"></i>
                </div>
                <h5 class="fw-bold mb-2">WhatsApp Customer Care</h5>
                <p class="text-muted small mb-1 fw-semibold text-dark">Salsabilla (+62 888-0270-6779)</p>
                <p class="text-muted small mb-3">Layanan konsultasi ukuran dan pesanan hari Senin - Sabtu pukul 08:00 - 20:00 WIB.</p>
                <a href="https://wa.me/6288802706779" target="_blank" rel="noopener noreferrer" class="btn btn-outline-vow btn-sm">
                    Chat WhatsApp <i class="bi bi-arrow-up-right ms-1"></i>
                </a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="p-4 bg-white rounded-4 border shadow-sm text-center h-100">
                <div class="rounded-circle p-3 d-inline-flex mb-3" style="background-color: var(--iv-dusty-pink-light); color: #9C5860;">
                    <i class="bi bi-envelope fs-2"></i>
                </div>
                <h5 class="fw-bold mb-2">Email Bantuan & Kerjasama</h5>
                <p class="text-muted small mb-3">Kirimkan pertanyaan resmi atau tawaran kolaborasi brand.</p>
                <a href="mailto:hello@itsvow.com" class="btn btn-outline-vow btn-sm">
                    hello@itsvow.com
                </a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="p-4 bg-white rounded-4 border shadow-sm text-center h-100">
                <div class="rounded-circle p-3 d-inline-flex mb-3" style="background-color: var(--iv-cream); color: #D38B78;">
                    <i class="bi bi-shop fs-2"></i>
                </div>
                <h5 class="fw-bold mb-2">Toko Its Vow</h5>
                <p class="text-muted small mb-3">Bakungan, Wedomartani, Ngemplak, Sleman, DI Yogyakarta.</p>
                <span class="badge bg-light text-dark border">Kontak Toko: Salsabilla (+62 888-0270-6779)</span>
            </div>
        </div>
    </div>
</div>
@endsection
