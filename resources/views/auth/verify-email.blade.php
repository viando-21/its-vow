@extends('layouts.shop')

@section('title', 'Verifikasi Email | It\'s Vow')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="bg-white rounded-5 border shadow p-4 p-md-5 text-center">
                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-4 mb-4" style="width: 80px; height: 80px;">
                    <i class="bi bi-envelope-check text-success fs-1"></i>
                </div>

                <h3 class="fw-bold mb-2">Verifikasi Alamat Email Anda</h3>
                <p class="text-muted mb-4">
                    Terima kasih telah bergabung di <strong>It's Vow</strong>! Kami telah mengirimkan tautan verifikasi ke alamat email <strong>{{ auth()->user()->email ?? 'Anda' }}</strong>.
                </p>

                <div class="alert alert-light border rounded-4 text-start small mb-4 p-3" style="background-color: var(--iv-cream);">
                    <div class="fw-bold text-dark mb-1"><i class="bi bi-info-circle me-1"></i> Langkah Selanjutnya:</div>
                    <ol class="mb-0 ps-3">
                        <li>Buka aplikasi atau webmail Anda (Gmail, Yahoo, Outlook, dll).</li>
                        <li>Cari email masuk dari <strong>It's Vow</strong>. Jika tidak ditemukan, periksa folder <em>Spam / Junk</em>.</li>
                        <li>Klik tombol <strong>"Verifikasi Alamat Email"</strong> di dalam email tersebut.</li>
                    </ol>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show rounded-pill small mb-4" role="alert">
                        <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 mb-4">
                    <form action="{{ route('verification.send') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary-vow px-4 py-2">
                            <i class="bi bi-send me-1"></i> Kirim Ulang Email Verifikasi
                        </button>
                    </form>

                    <a href="{{ route('home') }}" class="btn btn-outline-secondary px-4 py-2 rounded-pill">
                        Lanjut ke Beranda
                    </a>
                </div>

                <div class="pt-3 border-top">
                    <form action="{{ route('logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-link text-muted small text-decoration-none">
                            <i class="bi bi-box-arrow-right me-1"></i> Masuk dengan akun lain (Logout)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
