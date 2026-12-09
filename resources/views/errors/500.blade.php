@extends('layouts.shop')

@section('title', '500 - Gangguan Sistem | It\'s Vow')

@section('content')
<div class="container py-5 text-center">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="py-5">
                <div class="display-1 fw-bold text-danger mb-2">500</div>
                <h3 class="fw-bold mb-3">Terjadi Gangguan pada Server</h3>
                <p class="text-muted mb-4 lead fs-6">
                    Sistem kami sedang mengalami kendala teknis sementara saat memproses permintaan Anda. Tim kami telah mencatat kejadian ini dan sedang melakukan perbaikan.
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="{{ route('home') }}" class="btn btn-primary-vow px-4 py-2">
                        <i class="bi bi-house me-1"></i> Ke Halaman Utama
                    </a>
                    <a href="{{ route('contact') }}" class="btn btn-outline-secondary px-4 py-2 rounded-pill">
                        <i class="bi bi-headset me-1"></i> Hubungi Dukungan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
