@extends('layouts.admin')

@section('title', 'Pengaturan Aplikasi')
@section('page_title', 'Pengaturan Aplikasi')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf

        {{-- Store Information --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="bi bi-shop me-2 text-sage"></i>Informasi Toko</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="store_name" class="form-label fw-semibold">Nama Toko / Brand</label>
                        <input type="text" id="store_name" name="store_name"
                               class="form-control @error('store_name') is-invalid @enderror"
                               value="{{ old('store_name', $settings['store_name']) }}" required>
                        @error('store_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="store_phone" class="form-label fw-semibold">Telepon Toko</label>
                        <input type="text" id="store_phone" name="store_phone"
                               class="form-control @error('store_phone') is-invalid @enderror"
                               value="{{ old('store_phone', $settings['store_phone']) }}" required>
                        @error('store_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="store_email" class="form-label fw-semibold">Email Toko</label>
                        <input type="email" id="store_email" name="store_email"
                               class="form-control @error('store_email') is-invalid @enderror"
                               value="{{ old('store_email', $settings['store_email']) }}" required>
                        @error('store_email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="store_address" class="form-label fw-semibold">Alamat Toko</label>
                        <textarea id="store_address" name="store_address" rows="2"
                                  class="form-control @error('store_address') is-invalid @enderror"
                                  required>{{ old('store_address', $settings['store_address']) }}</textarea>
                        @error('store_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Shipping Configuration --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="bi bi-truck me-2 text-sage"></i>Biaya Pengiriman (Flat Rate)</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info border-0 bg-light">
                    <i class="bi bi-info-circle me-1"></i>
                    Biaya pengiriman menggunakan metode <strong>flat rate</strong> yang dikendalikan admin. Masukkan nominal dalam Rupiah tanpa titik pemisah.
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="shipping_flat_reguler" class="form-label fw-semibold">Ongkir Reguler (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" id="shipping_flat_reguler" name="shipping_flat_reguler"
                                   class="form-control @error('shipping_flat_reguler') is-invalid @enderror"
                                   value="{{ old('shipping_flat_reguler', $settings['shipping_flat_reguler']) }}" min="0" required>
                        </div>
                        @error('shipping_flat_reguler')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="shipping_flat_express" class="form-label fw-semibold">Ongkir Express (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" id="shipping_flat_express" name="shipping_flat_express"
                                   class="form-control @error('shipping_flat_express') is-invalid @enderror"
                                   value="{{ old('shipping_flat_express', $settings['shipping_flat_express']) }}" min="0" required>
                        </div>
                        @error('shipping_flat_express')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Midtrans Payment Gateway --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0"><i class="bi bi-credit-card me-2" style="color: var(--iv-teal);"></i>Payment Gateway - Midtrans</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-warning border-0">
                    <i class="bi bi-shield-lock me-1"></i>
                    Konfigurasi Midtrans dikelola melalui file <code>.env</code> pada server. Server Key tidak ditampilkan secara penuh untuk alasan keamanan.
                </div>
                <table class="table table-bordered mb-0">
                    <tbody>
                        <tr>
                            <td class="fw-semibold bg-light" style="width: 250px;">Mode Aktif</td>
                            <td>
                                @if($settings['midtrans_is_production'] === 'Production')
                                    <span class="badge bg-danger"><i class="bi bi-lightning-charge me-1"></i>Production (LIVE)</span>
                                @else
                                    <span class="badge bg-info text-dark"><i class="bi bi-bug me-1"></i>Sandbox (Testing)</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-semibold bg-light">Server Key (masked)</td>
                            <td><code>{{ $settings['midtrans_server_key_masked'] }}</code></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold bg-light">Client Key</td>
                            <td><code>{{ $settings['midtrans_client_key'] ?: 'Belum dikonfigurasi' }}</code></td>
                        </tr>
                        <tr>
                            <td class="fw-semibold bg-light">Webhook / Notification URL</td>
                            <td>
                                <code>{{ url('/webhook/midtrans') }}</code>
                                <div class="text-muted small mt-1">Salin URL ini ke dashboard Midtrans → Settings → Payment → Notification URL</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-end mb-5">
            <button type="submit" class="btn btn-sage btn-lg px-5">
                <i class="bi bi-check-lg me-1"></i> Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
