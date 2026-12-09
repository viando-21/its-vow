@extends('layouts.shop')

@section('title', '403 - Akses Ditolak | It\'s Vow')

@section('content')
<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="py-5">
                <div class="display-1 fw-bold mb-2" style="color: var(--iv-teal);">403</div>
                <h1 class="h3 fw-bold mb-3">Akses Ditolak</h1>
                <p class="text-muted mb-4 lead fs-6">
                    {{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Anda tidak memiliki izin untuk mengakses halaman atau tindakan ini.' }}
                </p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="{{ route('home') }}" class="btn btn-primary-vow px-4 py-2">
                        <i class="bi bi-house me-1" aria-hidden="true"></i> Kembali ke Beranda
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-outline-vow px-4 py-2">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Halaman Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
