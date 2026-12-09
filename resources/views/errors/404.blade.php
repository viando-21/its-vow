@extends('layouts.shop')

@section('title', '404 - Halaman Tidak Ditemukan | It\'s Vow')

@section('content')
<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="py-5">
                <div class="display-1 fw-bold mb-2" style="color: var(--iv-teal);">404</div>
                <h3 class="fw-bold mb-3">Halaman Tidak Ditemukan</h3>
                <p class="text-muted mb-4 lead fs-6">
                    Halaman pakaian anak atau tautan yang Anda tuju mungkin telah dipindahkan, dihapus, atau alamat URL yang dimasukkan salah.
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="{{ route('home') }}" class="btn btn-primary-vow px-4 py-2">
                        <i class="bi bi-house me-1"></i> Kembali ke Beranda
                    </a>
                    <a href="{{ route('shop.index') }}" class="btn btn-outline-vow px-4 py-2">
                        <i class="bi bi-bag me-1"></i> Lihat Koleksi Baju
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
