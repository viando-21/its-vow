@extends('layouts.shop')

@section('title', "Daftar Akun Baru | It's Vow")

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="surface-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-itsvow.png') }}" alt="Its Vow" class="brand-logo-auth mb-3">
                    <h1 class="h4 fw-bold mb-1">Daftar Akun Pelanggan</h1>
                    <p class="text-muted small mb-0">Buat akun untuk checkout lebih cepat dan memantau riwayat pesanan Anda.</p>
                </div>

                <div class="d-grid mb-3">
                    <a href="{{ route('auth.google') }}" class="btn btn-outline-vow">
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Daftar dengan Google</span>
                    </a>
                </div>

                <div class="position-relative text-center my-3">
                    <hr class="text-muted">
                    <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted small">atau daftar dengan email</span>
                </div>

                <form action="{{ route('register') }}" method="POST" id="registerForm">
                    @csrf
                    <div class="mb-3">
                        <label for="regName" class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="regName" name="name" maxlength="100" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required placeholder="Nama lengkap Anda" autocomplete="name">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="regEmail" class="form-label small fw-bold">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email" id="regEmail" name="email" maxlength="255" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required placeholder="nama@email.com" autocomplete="email">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="regPhone" class="form-label small fw-bold">Nomor HP (Hanya Angka) <span class="text-danger">*</span></label>
                        <input type="tel" id="regPhone" name="phone" inputmode="numeric" pattern="[0-9]+" minlength="8" maxlength="20" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" required placeholder="08123456789" autocomplete="tel">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="regPassword" class="form-label small fw-bold">Kata Sandi (Min. 8 karakter) <span class="text-danger">*</span></label>
                        <input type="password" id="regPassword" name="password" minlength="8" class="form-control @error('password') is-invalid @enderror" required placeholder="Minimal 8 karakter" autocomplete="new-password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="regPasswordConf" class="form-label small fw-bold">Ulangi Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" id="regPasswordConf" name="password_confirmation" minlength="8" class="form-control" required placeholder="Ketik ulang kata sandi" autocomplete="new-password">
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary-vow" id="registerSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none" id="registerSpinner" role="status" aria-hidden="true"></span>
                            <span>Daftar Akun</span>
                        </button>
                    </div>

                    <div class="text-center small text-muted">
                        Sudah memiliki akun? <a href="{{ route('login') }}" class="fw-bold text-decoration-none" style="color: var(--iv-teal);">Masuk di sini</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('registerForm')?.addEventListener('submit', function () {
        const btn = document.getElementById('registerSubmitBtn');
        const spinner = document.getElementById('registerSpinner');
        if (btn && spinner) {
            btn.disabled = true;
            spinner.classList.remove('d-none');
        }
    });
</script>
@endpush
