<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-itsvow.png') }}">
    <title>@yield('page_title', 'Dashboard') | Admin Its Vow</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js" defer></script>

    @stack('styles')
</head>
<body>
    <a href="#admin-main" class="skip-link">Lewati ke konten admin</a>
    <div class="admin-backdrop" id="adminBackdrop" aria-hidden="true"></div>

    <div class="admin-wrapper">
        <aside class="admin-sidebar" id="adminSidebar" aria-label="Menu navigasi admin">
            <div class="admin-sidebar-header d-flex align-items-center justify-content-between gap-2">
                <a href="{{ route('admin.dashboard') }}" class="admin-sidebar-brand-box text-decoration-none gap-2">
                    <img src="{{ asset('images/logo-itsvow.png') }}" alt="Its Vow" class="brand-logo-admin">
                    <span class="small fw-bold text-dark border-start ps-2">Admin Panel</span>
                </a>
                <button type="button" class="btn btn-sm btn-outline-light d-lg-none" id="sidebarCloseBtn" aria-label="Tutup menu samping">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <nav class="admin-nav">
                <div class="admin-nav-section">Ringkasan</div>
                <a href="{{ route('admin.dashboard') }}" class="admin-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2" aria-hidden="true"></i>
                    <span>Dashboard Utama</span>
                </a>

                <div class="admin-nav-section">Produk & Rak</div>
                <a href="{{ route('admin.categories.index') }}" class="admin-nav-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    <i class="bi bi-folder2-open" aria-hidden="true"></i>
                    <span>Kategori Produk</span>
                </a>
                <a href="{{ route('admin.products.index') }}" class="admin-nav-item {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                    <i class="bi bi-tags" aria-hidden="true"></i>
                    <span>Katalog Produk</span>
                </a>
                <a href="{{ route('admin.variants.index') }}" class="admin-nav-item {{ request()->routeIs('admin.variants.*') ? 'active' : '' }}">
                    <i class="bi bi-upc-scan" aria-hidden="true"></i>
                    <span>Variasi & SKU</span>
                </a>
                <a href="{{ route('admin.warehouses.index') }}" class="admin-nav-item {{ request()->routeIs('admin.warehouses.*') ? 'active' : '' }}">
                    <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
                    <span>Rak Penyimpanan Toko</span>
                </a>

                <div class="admin-nav-section">Stok & Opname</div>
                <a href="{{ route('admin.stock_opname.index') }}" class="admin-nav-item {{ request()->routeIs('admin.stock_opname.*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-check" aria-hidden="true"></i>
                    <span>Stock Opname</span>
                </a>
                <a href="{{ route('admin.inventory.movements') }}" class="admin-nav-item {{ request()->routeIs('admin.inventory.movements') ? 'active' : '' }}">
                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                    <span>Histori Mutasi Stok</span>
                </a>
                <a href="{{ route('admin.inventory.stock_in') }}" class="admin-nav-item {{ request()->routeIs('admin.inventory.stock_in') ? 'active' : '' }}">
                    <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i>
                    <span>Input Stok Masuk</span>
                </a>
                <a href="{{ route('admin.inventory.stock_out') }}" class="admin-nav-item {{ request()->routeIs('admin.inventory.stock_out') ? 'active' : '' }}">
                    <i class="bi bi-box-arrow-up" aria-hidden="true"></i>
                    <span>Input Stok Keluar</span>
                </a>

                <div class="admin-nav-section">Penjualan</div>
                <a href="{{ route('admin.orders.index') }}" class="admin-nav-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    <span>Kelola Pesanan</span>
                </a>

                <div class="admin-nav-section">Analitik & Laporan</div>
                <a href="{{ route('admin.analytics.velocity') }}" class="admin-nav-item {{ request()->routeIs('admin.analytics.velocity') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
                    <span>Fast & Slow Moving</span>
                </a>
                <a href="{{ route('admin.reports.index') }}" class="admin-nav-item {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i>
                    <span>Laporan Lengkap</span>
                </a>
                <a href="{{ route('admin.settings.index') }}" class="admin-nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <i class="bi bi-gear" aria-hidden="true"></i>
                    <span>Pengaturan Sistem</span>
                </a>
            </nav>

            <div class="admin-sidebar-footer d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-width-0">
                    <div class="rounded text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 36px; height: 36px; font-size: 0.85rem; background-color: var(--iv-teal);">
                        {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <div class="small text-truncate">
                        <div class="fw-bold text-white text-truncate">{{ Str::limit(auth()->user()->name ?? 'Admin', 16) }}</div>
                        <div style="font-size: 0.72rem; color: #A7BEBA;">Administrator</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light px-2" aria-label="Logout" title="Logout">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-content">
            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button type="button" class="btn btn-outline-vow btn-sm d-lg-none" id="sidebarToggleBtn" aria-controls="adminSidebar" aria-expanded="false" aria-label="Buka menu navigasi">
                        <i class="bi bi-list fs-5" aria-hidden="true"></i>
                        <span>Menu</span>
                    </button>
                    <h1 class="h5 mb-0 fw-bold">@yield('page_title', 'Dashboard')</h1>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-vow">
                        <i class="bi bi-shop" aria-hidden="true"></i>
                        <span class="d-none d-md-inline">Toko Online</span>
                    </a>
                </div>
            </header>

            <div class="container-fluid px-3 px-md-4 mt-3">
                @php
                    $hasAdminSession = request()->hasSession();
                    $adminSuccess = $hasAdminSession ? session('success') : null;
                    $adminError = $hasAdminSession ? session('error') : null;
                @endphp

                @if($adminSuccess)
                    <div class="alert alert-success alert-dismissible fade show border d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-check-circle-fill text-success" aria-hidden="true"></i>
                        <div>{{ $adminSuccess }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
                    </div>
                @endif

                @if($adminError)
                    <div class="alert alert-danger alert-dismissible fade show border d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill text-danger" aria-hidden="true"></i>
                        <div>{{ $adminError }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
                    </div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="alert alert-danger alert-dismissible fade show border" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> Mohon periksa input Anda:</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
                    </div>
                @endif
            </div>

            <main id="admin-main" class="container-fluid px-3 px-md-4 py-3 flex-grow-1">
                @yield('content')
            </main>

            <footer class="p-3 px-4 border-top bg-white text-muted small d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>It's Vow | Sistem Stock Opname & Penjualan Online</div>
                <div>Laravel 11 & Midtrans</div>
            </footer>
        </div>
    </div>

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
    <script>
        (function () {
            const sidebar = document.getElementById('adminSidebar');
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            const closeBtn = document.getElementById('sidebarCloseBtn');
            const backdrop = document.getElementById('adminBackdrop');

            function openDrawer() {
                sidebar?.classList.add('show');
                backdrop?.classList.add('show');
                toggleBtn?.setAttribute('aria-expanded', 'true');
            }

            function closeDrawer(restoreFocus = false) {
                sidebar?.classList.remove('show');
                backdrop?.classList.remove('show');
                toggleBtn?.setAttribute('aria-expanded', 'false');
                if (restoreFocus) toggleBtn?.focus();
            }

            toggleBtn?.addEventListener('click', () => {
                if (sidebar?.classList.contains('show')) {
                    closeDrawer(true);
                } else {
                    openDrawer();
                }
            });

            closeBtn?.addEventListener('click', () => closeDrawer(true));
            backdrop?.addEventListener('click', () => closeDrawer(true));

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && sidebar?.classList.contains('show')) {
                    closeDrawer(true);
                }
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>
