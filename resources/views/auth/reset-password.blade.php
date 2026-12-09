@extends('layouts.shop')

@section('title', "Atur Ulang Kata Sandi | It's Vow")

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="surface-card p-4 p-md-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-itsvow.png') }}" alt="Its Vow" class="brand-logo-auth mb-3">
                    <h1 class="h4 fw-bold mb-1">Atur Ulang Kata Sandi</h1>
                    <p class="text-muted small">Buat kata sandi baru minimal 8 karakter untuk mengamankan akun Anda.</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show rounded-4 small mb-4 p-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" id="resetForm">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="mb-3">
                        <label for="resetEmail" class="form-label small fw-bold">Alamat Email</label>
                        <input type="email" id="resetEmail" name="email" value="{{ $email ?? old('email') }}" class="form-control bg-light" required readonly>
                    </div>

                    <div class="mb-3">
                        <label for="resetPassword" class="form-label small fw-bold">Kata Sandi Baru (Min. 8 Karakter)</label>
                        <input type="password" id="resetPassword" name="password" minlength="8" class="form-control" required placeholder="Minimal 8 karakter" autofocus>
                    </div>

                    <div class="mb-4">
                        <label for="resetPasswordConf" class="form-label small fw-bold">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" id="resetPasswordConf" name="password_confirmation" minlength="8" class="form-control" required placeholder="Ketik ulang kata sandi">
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary-vow" id="resetSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none" id="resetSpinner" role="status" aria-hidden="true"></span>
                            <span>Simpan Kata Sandi Baru</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('resetForm')?.addEventListener('submit', function() {
        const btn = document.getElementById('resetSubmitBtn');
        const spinner = document.getElementById('resetSpinner');
        if (btn && spinner) {
            btn.disabled = true;
            spinner.classList.remove('d-none');
        }
    });
</script>
@endsection
