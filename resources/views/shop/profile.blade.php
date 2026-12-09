@extends('layouts.shop')

@section('title', "Kelola Profil Akun | It's Vow")

@section('content')
<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Kelola Profil</li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-4">
    <div class="row g-4 justify-content-center">
        <div class="col-lg-4">
            <div class="surface-card p-4">
                <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                    <div class="rounded d-flex align-items-center justify-content-center text-white fw-bold" style="width: 48px; height: 48px; background-color: var(--iv-teal);">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <h1 class="h5 fw-bold mb-0">{{ $user->name }}</h1>
                        <div class="small text-muted">{{ $user->email }}</div>
                    </div>
                </div>
                <div class="small text-muted d-flex flex-column gap-2">
                    <div><strong class="text-dark">Peran Akun:</strong> {{ $user->isAdmin() ? 'Administrator' : 'Pelanggan' }}</div>
                    <div><strong class="text-dark">Nomor HP:</strong> {{ $user->phone ?: 'Belum diisi' }}</div>
                    <div><strong class="text-dark">Alamat Utama:</strong> {{ $defaultAddress ? $defaultAddress->full_address : 'Belum disimpan' }}</div>
                </div>
                <hr>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-vow btn-sm w-100">
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                    <span>Lihat Riwayat Pesanan Saya</span>
                </a>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="surface-card p-4">
                <h2 class="h5 fw-bold mb-1">Perbarui Informasi Akun & Alamat</h2>
                <p class="text-muted small mb-4">Perubahan data profil akan otomatis digunakan saat proses checkout berikutnya.</p>

                <form action="{{ route('profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="profileName" class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" id="profileName" name="name" maxlength="100" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="profilePhone" class="form-label small fw-bold">Nomor HP (Hanya Angka) <span class="text-danger">*</span></label>
                            <input type="tel" id="profilePhone" name="phone" inputmode="numeric" pattern="[0-9]+" minlength="8" maxlength="20" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror" required placeholder="08123456789">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="profileEmail" class="form-label small fw-bold">Email Akun</label>
                            <input type="email" id="profileEmail" value="{{ $user->email }}" class="form-control bg-light" readonly disabled>
                        </div>

                        <div class="col-12">
                            <label for="profileAddress" class="form-label small fw-bold">Alamat Pengiriman Utama (Maks. 255 karakter)</label>
                            <textarea id="profileAddress" name="address_line" rows="2" maxlength="255" class="form-control @error('address_line') is-invalid @enderror" placeholder="Nama jalan, nomor rumah, RT/RW">{{ old('address_line', $defaultAddress->address_line ?? '') }}</textarea>
                            @error('address_line')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="profileProvince" class="form-label small fw-bold">Provinsi</label>
                            <input type="text" id="profileProvince" name="province" maxlength="100" value="{{ old('province', $defaultAddress->province ?? '') }}" class="form-control" placeholder="DI Yogyakarta">
                        </div>

                        <div class="col-md-6">
                            <label for="profileCity" class="form-label small fw-bold">Kota / Kabupaten</label>
                            <input type="text" id="profileCity" name="city" maxlength="100" value="{{ old('city', $defaultAddress->city ?? '') }}" class="form-control" placeholder="Sleman">
                        </div>

                        <div class="col-md-6">
                            <label for="profileDistrict" class="form-label small fw-bold">Kecamatan</label>
                            <input type="text" id="profileDistrict" name="district" maxlength="100" value="{{ old('district', $defaultAddress->district ?? '') }}" class="form-control" placeholder="Ngemplak">
                        </div>

                        <div class="col-md-6">
                            <label for="profilePostal" class="form-label small fw-bold">Kode Pos</label>
                            <input type="text" id="profilePostal" name="postal_code" inputmode="numeric" pattern="[0-9]*" maxlength="10" value="{{ old('postal_code', $defaultAddress->postal_code ?? '') }}" class="form-control @error('postal_code') is-invalid @enderror" placeholder="55584">
                            @error('postal_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary-vow">
                            <i class="bi bi-check2" aria-hidden="true"></i>
                            <span>Simpan Perubahan Profil</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
