<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-itsvow.png') }}">
    <title>@yield('title', "Its Vow | Little Looks, Big Love - Pakaian Anak Minimalis")</title>
    <meta name="description" content="@yield('meta_description', "Koleksi pakaian anak It's Vow berbahan katun dan linen lembut untuk kenyamanan harian si kecil.")">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">

    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    <div class="announcement-bar">
        <span>Pembayaran terverifikasi via Midtrans | Stok real-time terhubung langsung dengan rak toko</span>
    </div>

    <header>
        <nav class="navbar navbar-expand-lg navbar-vow" aria-label="Navigasi utama">
            <div class="container">
                <a class="navbar-brand-vow" href="{{ route('home') }}">
                    <img src="{{ asset('images/logo-itsvow.png') }}" alt="Its Vow" class="brand-logo-nav">
                </a>

                <button class="navbar-toggler border px-2 py-2" type="button" data-bs-toggle="collapse" data-bs-target="#navbarVowNav" aria-controls="navbarVowNav" aria-expanded="false" aria-label="Buka menu navigasi">
                    <span class="d-inline-flex align-items-center gap-1 small fw-semibold text-dark">
                        <i class="bi bi-list fs-5" aria-hidden="true"></i>
                        <span>Menu</span>
                    </span>
                </button>

                <div class="collapse navbar-collapse" id="navbarVowNav">
                    <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                        <li class="nav-item">
                            <a class="nav-link nav-link-vow {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link nav-link-vow {{ request()->routeIs('shop.index') && request('sort') !== 'best_seller' ? 'active' : '' }}" href="{{ route('shop.index') }}">Katalog</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link nav-link-vow {{ request('sort') === 'best_seller' ? 'active' : '' }}" href="{{ route('shop.index', ['sort' => 'best_seller']) }}">Best Sellers</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link nav-link-vow {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">Tentang Kami</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link nav-link-vow {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Kontak</a>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center gap-2 pt-2 pt-lg-0">
                        <a href="{{ route('shop.index') }}" class="nav-icon-btn" aria-label="Cari produk di katalog" title="Cari Produk">
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </a>

                        @php
                            $cartCount = 0;
                            $navUser = null;
                            try {
                                $navUser = auth()->user();
                                if ($navUser) {
                                    $cart = \App\Models\Cart::where('user_id', $navUser->id)->first();
                                    $cartCount = $cart ? $cart->total_items_count : 0;
                                } else {
                                    $cart = \App\Models\Cart::where('session_id', session()->getId())->first();
                                    $cartCount = $cart ? $cart->total_items_count : 0;
                                }
                            } catch (\Throwable $e) {
                                $cartCount = 0;
                                $navUser = null;
                            }
                        @endphp
                        <a href="{{ route('cart.index') }}" class="nav-icon-btn" aria-label="Keranjang belanja ({{ $cartCount }} item)" title="Keranjang Belanja">
                            <i class="bi bi-bag" aria-hidden="true"></i>
                            @if($cartCount > 0)
                                <span class="position-absolute top-0 start-100 translate-middle badge bg-danger" style="font-size: 0.68rem;">
                                    {{ $cartCount }}
                                </span>
                            @endif
                        </a>

                        @if($navUser)
                            <div class="dropdown">
                                <button class="btn btn-outline-vow dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                                    <span class="d-none d-md-inline">{{ Str::limit($navUser->name, 14) }}</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end border mt-2 p-2" style="border-radius: var(--iv-radius); min-width: 210px; box-shadow: var(--iv-shadow-elevated);">
                                    @if($navUser->isAdmin())
                                        <li>
                                            <a class="dropdown-item py-2 fw-semibold" style="color: var(--iv-teal);" href="{{ route('admin.dashboard') }}">
                                                <i class="bi bi-speedometer2 me-2" aria-hidden="true"></i> Admin Dashboard
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                    @endif
                                    <li>
                                        <a class="dropdown-item py-2" href="{{ route('profile.edit') }}">
                                            <i class="bi bi-person me-2" aria-hidden="true"></i> Kelola Profil
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item py-2" href="{{ route('orders.index') }}">
                                            <i class="bi bi-box-seam me-2" aria-hidden="true"></i> Pesanan Saya
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <form action="{{ route('logout') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item py-2 text-danger">
                                                <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i> Logout
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-outline-vow btn-sm">Login</a>
                            <a href="{{ route('register') }}" class="btn btn-primary-vow btn-sm">Daftar</a>
                        @endif
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <div class="container mt-3">
        @php
            $hasSession = request()->hasSession();
            $flashSuccess = $hasSession ? session('success') : null;
            $flashError = $hasSession ? session('error') : null;
            $flashInfo = $hasSession ? session('info') : null;
        @endphp

        @if($flashSuccess)
            <div class="alert alert-success alert-dismissible fade show border d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i>
                <div>{{ $flashSuccess }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
            </div>
        @endif

        @if($flashError)
            <div class="alert alert-danger alert-dismissible fade show border d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill text-danger" aria-hidden="true"></i>
                <div>{{ $flashError }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
            </div>
        @endif

        @if($flashInfo)
            <div class="alert alert-info alert-dismissible fade show border d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-info-circle-fill text-info" aria-hidden="true"></i>
                <div>{{ $flashInfo }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="alert alert-danger alert-dismissible fade show border" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> Mohon periksa kembali formulir:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
            </div>
        @endif
    </div>

    <main id="main-content" class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="bg-white border-top mt-5 pt-5 pb-4">
        <div class="container">
            <div class="row g-4 mb-4">
                <div class="col-lg-5 col-md-6">
                    <img src="{{ asset('images/logo-itsvow.png') }}" alt="Its Vow" class="brand-logo-footer mb-3">
                    <p class="text-muted small pe-lg-4 mb-0">
                        Brand pakaian anak Indonesia dengan potongan nyaman berbahan katun dan linen lembut untuk aktivitas sehari-hari si kecil.
                    </p>
                </div>

                <div class="col-lg-3 col-md-3 col-6">
                    <h2 class="h6 fw-bold mb-3">Koleksi</h2>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li><a href="{{ route('shop.index', ['category' => 'dress-anak']) }}" class="text-muted text-decoration-none">Dress Anak</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'setelan-casual']) }}" class="text-muted text-decoration-none">Setelan Casual</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'piyama-sleepwear']) }}" class="text-muted text-decoration-none">Piyama & Sleepwear</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'atasan-blouse']) }}" class="text-muted text-decoration-none">Atasan & Blouse</a></li>
                        <li><a href="{{ route('shop.index', ['category' => 'outer-cardigan']) }}" class="text-muted text-decoration-none">Outer & Cardigan</a></li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-3 col-6">
                    <h2 class="h6 fw-bold mb-3">Layanan & Kebijakan</h2>
                    <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                        <li><a href="{{ route('orders.index') }}" class="text-muted text-decoration-none">Riwayat & Status Pesanan</a></li>
                        <li><a href="{{ route('about') }}" class="text-muted text-decoration-none">Tentang It's Vow</a></li>
                        <li><a href="{{ route('contact') }}" class="text-muted text-decoration-none">Kontak & Toko Sleman</a></li>
                        <li><a href="{{ route('shipping.policy') }}" class="text-muted text-decoration-none">Kebijakan Pengiriman</a></li>
                        <li><a href="{{ route('return.policy') }}" class="text-muted text-decoration-none">Retur & Pengembalian</a></li>
                        <li><a href="{{ route('privacy.policy') }}" class="text-muted text-decoration-none">Kebijakan Privasi & Ketentuan</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-top pt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 text-muted small">
                <div>&copy; {{ date('Y') }} Its Vow Kids Apparel. Seluruh hak cipta dilindungi.</div>
                <div>Pembayaran Resmi Midtrans | Sleman, Yogyakarta</div>
            </div>
        </div>
    </footer>

    <!-- Shared Confirmation Modal -->
    <div class="modal fade" id="vowConfirmModal" tabindex="-1" aria-labelledby="vowConfirmModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-sm">
                <div class="modal-header border-bottom py-2 px-3">
                    <h2 class="modal-title fs-6 fw-bold mb-0" id="vowConfirmModalTitle">Konfirmasi Tindakan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-3 py-3 small" id="vowConfirmMessage">Apakah Anda yakin ingin melanjutkan tindakan ini?</div>
                <div class="modal-footer border-top py-2 px-3 gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tidak</button>
                    <button type="button" class="btn btn-sm btn-danger" id="vowConfirmSubmitBtn">Ya, Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const modalEl = document.getElementById('vowConfirmModal');
            const msgEl = document.getElementById('vowConfirmMessage');
            const submitBtn = document.getElementById('vowConfirmSubmitBtn');
            let pendingForm = null;

            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage) {
                    return;
                }
                if (form.dataset.confirmed === 'true') {
                    delete form.dataset.confirmed;
                    return;
                }
                e.preventDefault();

                if (!modalEl || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                    if (window.confirm(form.dataset.confirmMessage)) {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                    return;
                }

                pendingForm = form;
                if (msgEl) msgEl.textContent = form.dataset.confirmMessage;
                if (submitBtn) {
                    submitBtn.textContent = form.dataset.confirmLabel || 'Ya, Hapus';
                    submitBtn.className = 'btn btn-sm ' + (form.dataset.confirmVariant || 'btn-danger');
                }
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });

            submitBtn?.addEventListener('click', function () {
                if (!pendingForm) return;
                const formToSubmit = pendingForm;
                pendingForm = null;
                formToSubmit.dataset.confirmed = 'true';
                if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
                formToSubmit.submit();
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
