@extends('layouts.shop')

@section('title', "Lupa Kata Sandi | It's Vow")

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="surface-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-itsvow.png') }}" alt="Its Vow" class="brand-logo-auth mb-3">
                    <h1 class="h4 fw-bold mb-1">Lupa Kata Sandi?</h1>
                    <p class="text-muted small">Masukkan email yang terdaftar. Kami akan mengirimkan tautan aman untuk mereset kata sandi Anda.</p>
                </div>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show rounded-4 small mb-4 p-3" role="alert">
                        <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show rounded-4 small mb-4 p-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form action="{{ route('password.email') }}" method="POST" id="forgotForm">
                    @csrf
                    <div class="mb-4">
                        <label for="forgotEmail" class="form-label small fw-bold">Alamat Email Terdaftar</label>
                        <input type="email" id="forgotEmail" name="email" value="{{ old('email') }}" class="form-control" required placeholder="nama@email.com" autofocus>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary-vow" id="forgotSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none" id="forgotSpinner" role="status" aria-hidden="true"></span>
                            <span>Kirim Tautan Reset</span>
                        </button>
                    </div>

                    <div class="text-center small text-muted">
                        Ingat kata sandi Anda? <a href="{{ route('login') }}" class="fw-bold text-decoration-none" style="color: var(--iv-sage-dark);">Kembali ke Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('forgotForm')?.addEventListener('submit', function() {
        const btn = document.getElementById('forgotSubmitBtn');
        const spinner = document.getElementById('forgotSpinner');
        if (btn && spinner) {
            btn.disabled = true;
            spinner.classList.remove('d-none');
        }
    });
</script>
@endsection
