@extends('layouts.shop')

@section('title', "Masuk Akun | It's Vow")

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="surface-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-itsvow.png') }}" alt="Its Vow" class="brand-logo-auth mb-3">
                    <h1 class="h4 fw-bold mb-1">Masuk ke Akun Anda</h1>
                    <p class="text-muted small mb-0">Masuk sebagai pelanggan atau administrator untuk mengelola pesanan dan stok.</p>
                </div>

                <div class="d-grid mb-3">
                    <a href="{{ route('auth.google') }}" class="btn btn-outline-vow">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Masuk dengan Google</span>
                    </a>
                </div>

                <div class="position-relative text-center my-3">
                    <hr class="text-muted">
                    <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small">atau dengan email</span>
                </div>

                <form action="{{ route('login') }}" method="POST" id="loginForm">
                    @csrf
                    <div class="mb-3">
                        <label for="emailInput" class="form-label small fw-bold">Alamat Email</label>
                        <input type="email" name="email" id="emailInput" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required placeholder="nama@email.com" autocomplete="email">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="passwordInput" class="form-label small fw-bold">Kata Sandi (Minimal 8 karakter)</label>
                        <input type="password" name="password" id="passwordInput" minlength="8" class="form-control @error('password') is-invalid @enderror" required placeholder="Minimal 8 karakter" autocomplete="current-password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="rememberMeCheck">
                            <label class="form-check-label small text-muted" for="rememberMeCheck">Ingat saya</label>
                        </div>
                        <a href="{{ route('password.request') }}" class="small text-decoration-none fw-medium" style="color: var(--iv-teal);">
                            Lupa kata sandi?
                        </a>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary-vow" id="loginSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none" id="loginSpinner" role="status" aria-hidden="true"></span>
                            <span>Login</span>
                        </button>
                    </div>

                    <div class="text-center small text-muted">
                        Belum memiliki akun? <a href="{{ route('register') }}" class="fw-bold text-decoration-none" style="color: var(--iv-teal);">Daftar di sini</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('loginForm')?.addEventListener('submit', function () {
        const btn = document.getElementById('loginSubmitBtn');
        const spinner = document.getElementById('loginSpinner');
        if (btn && spinner) {
            btn.disabled = true;
            spinner.classList.remove('d-none');
        }
    });
</script>
@endpush
