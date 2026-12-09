@extends('layouts.shop')

@section('title', '419 - Sesi Halaman Kedaluwarsa | It\'s Vow')

@section('content')
<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="py-5">
                <div class="display-1 fw-bold mb-2" style="color: var(--iv-teal);">419</div>
                <h1 class="h3 fw-bold mb-3">Sesi Halaman Telah Kedaluwarsa</h1>
                <p class="text-muted mb-4 lead fs-6">
                    Halaman atau formulir dibuka terlalu lama sehingga token keamanan (CSRF) sudah tidak berlaku. Silakan muat ulang halaman dan coba kirim kembali.
                </p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="{{ url()->previous() }}" class="btn btn-primary-vow px-4 py-2">
                        <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Muat Ulang &amp; Coba Lagi
                    </a>
                    <a href="{{ route('home') }}" class="btn btn-outline-vow px-4 py-2">
                        <i class="bi bi-house me-1" aria-hidden="true"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
