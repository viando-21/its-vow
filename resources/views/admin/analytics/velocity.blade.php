@extends('layouts.admin')

@section('page_title', 'Analisis Fast & Slow Moving SKU')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h2 class="h4 fw-bold mb-1">Analisis Pergerakan SKU (Fast, Slow & Non-Moving)</h2>
        <p class="text-muted small mb-0">Klasifikasi pergerakan berdasarkan unit keluar dan penjualan lunas pada periode terpilih.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="btn btn-outline-vow btn-sm">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
            <span>Ekspor PDF</span>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn btn-primary-vow btn-sm">
            <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
            <span>Ekspor Excel</span>
        </a>
    </div>
</div>

<div class="surface-card p-4 mb-4">
    <form action="{{ route('admin.analytics.velocity') }}" method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="periodSelect" class="form-label small fw-bold">Periode Analisis <span class="text-danger">*</span></label>
            <select name="period" class="form-select form-select-sm" id="periodSelect" required onchange="if(this.value !== 'custom') this.form.submit()">
                <option value="7_days" {{ $periodType === '7_days' ? 'selected' : '' }}>7 Hari Terakhir</option>
                <option value="30_days" {{ $periodType === '30_days' ? 'selected' : '' }}>30 Hari Terakhir</option>
                <option value="90_days" {{ $periodType === '90_days' ? 'selected' : '' }}>90 Hari Terakhir</option>
                <option value="custom" {{ $periodType === 'custom' ? 'selected' : '' }}>Kustom Rentang Tanggal</option>
            </select>
        </div>

        <div class="col-md-2 {{ $periodType === 'custom' ? '' : 'd-none' }}" id="customStartCol">
            <label class="form-label small fw-bold">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate->toDateString() }}" class="form-control form-control-sm">
        </div>

        <div class="col-md-2 {{ $periodType === 'custom' ? '' : 'd-none' }}" id="customEndCol">
            <label class="form-label small fw-bold">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate->toDateString() }}" class="form-control form-control-sm">
        </div>

        <div class="col-md-2">
            <label class="form-label small fw-bold">Min. Unit Fast-Moving</label>
            <input type="number" name="fast_min" value="{{ $fastMin }}" min="1" class="form-control form-control-sm">
        </div>

        <div class="col-md-2">
            <label class="form-label small fw-bold">Maks. Unit Slow-Moving</label>
            <input type="number" name="slow_max" value="{{ $slowMax }}" min="1" class="form-control form-control-sm">
        </div>

        <div class="col-md-1">
            <button type="submit" class="btn btn-primary-vow btn-sm w-100">Hitung</button>
        </div>
    </form>

    <div class="mt-3 pt-3 border-top small text-muted d-flex flex-wrap gap-4">
        <div><strong>Periode Terpilih:</strong> {{ $analysis['period']['start'] }} s/d {{ $analysis['period']['end'] }} ({{ $analysis['period']['days'] }} hari)</div>
        <div><span class="badge bg-success me-1">Fast-Moving:</span> &ge; {{ $fastMin }} unit terjual</div>
        <div><span class="badge bg-warning text-dark me-1">Slow-Moving:</span> 1 s/d {{ $slowMax }} unit terjual</div>
        <div><span class="badge bg-secondary me-1">Non-Moving:</span> 0 unit terjual dalam periode</div>
    </div>
</div>

<!-- Overview Stats Ribbon -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold text-uppercase">Total SKU Dianalisis</span>
            <h3 class="fw-bold my-1 text-dark">{{ $analysis['counts']['total'] }}</h3>
            <div class="small text-muted">Seluruh SKU aktif</div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-success small fw-bold text-uppercase">Fast-Moving</span>
            <h3 class="fw-bold my-1 text-success">{{ $analysis['counts']['fast'] }}</h3>
            <div class="small text-muted">Perputaran tinggi</div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-warning small fw-bold text-uppercase">Slow-Moving</span>
            <h3 class="fw-bold my-1 text-warning">{{ $analysis['counts']['slow'] }}</h3>
            <div class="small text-muted">Perputaran lambat</div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold text-uppercase">Non-Moving (Dead Stock)</span>
            <h3 class="fw-bold my-1 text-danger">{{ $analysis['counts']['non'] }}</h3>
            <div class="small text-muted">0 penjualan</div>
        </div>
    </div>
</div>

<!-- Nav Tabs for Categories -->
<div class="bg-white rounded-4 border shadow-sm p-4">
    <ul class="nav nav-pills mb-4 gap-2" id="velocityTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active rounded-pill px-3 py-2 fw-semibold" id="fast-tab" data-bs-toggle="pill" data-bs-target="#fastPane" type="button">
                <i class="bi bi-fire text-danger me-1"></i> Fast-Moving ({{ $analysis['counts']['fast'] }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link rounded-pill px-3 py-2 fw-semibold" id="slow-tab" data-bs-toggle="pill" data-bs-target="#slowPane" type="button">
                <i class="bi bi-hourglass-split text-warning me-1"></i> Slow-Moving ({{ $analysis['counts']['slow'] }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link rounded-pill px-3 py-2 fw-semibold" id="non-tab" data-bs-toggle="pill" data-bs-target="#nonPane" type="button">
                <i class="bi bi-pause-circle text-muted me-1"></i> Non-Moving ({{ $analysis['counts']['non'] }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="velocityTabsContent">
        <!-- Fast Moving Tab -->
        <div class="tab-pane fade show active" id="fastPane">
            @include('admin.analytics.partials.velocity_table', ['items' => $analysis['fast_moving'], 'badge' => 'bg-success', 'badgeText' => 'Fast-Moving'])
        </div>

        <!-- Slow Moving Tab -->
        <div class="tab-pane fade" id="slowPane">
            @include('admin.analytics.partials.velocity_table', ['items' => $analysis['slow_moving'], 'badge' => 'bg-warning text-dark', 'badgeText' => 'Slow-Moving'])
        </div>

        <!-- Non Moving Tab -->
        <div class="tab-pane fade" id="nonPane">
            @include('admin.analytics.partials.velocity_table', ['items' => $analysis['non_moving'], 'badge' => 'bg-secondary', 'badgeText' => 'Non-Moving'])
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const periodSelect = document.getElementById('periodSelect');
        const startCol = document.getElementById('customStartCol');
        const endCol = document.getElementById('customEndCol');
        if (!periodSelect || !startCol || !endCol) return;

        periodSelect.addEventListener('change', () => {
            if (periodSelect.value === 'custom') {
                startCol.classList.remove('d-none');
                endCol.classList.remove('d-none');
            } else {
                startCol.classList.add('d-none');
                endCol.classList.add('d-none');
            }
        });
    })();
</script>
@endpush
