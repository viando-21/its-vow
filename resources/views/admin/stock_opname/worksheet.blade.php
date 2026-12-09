@extends('layouts.admin')

@section('page_title', 'Lembar Hitung Stock Opname: #' . $session->session_number)

@section('content')
<!-- Header & Action Ribbon -->
<div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-dark font-monospace fs-6">#{{ $session->session_number }}</span>
                <span class="badge {{ $session->status_badge_class }} fs-6">{{ $session->status_label }}</span>
                <span class="badge badge-vow-sage">
                    <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $session->warehouse->name }}{{ $session->location ? ' / Rak ' . $session->location->code : '' }}
                </span>
            </div>
            <h4 class="fw-bold mb-1">{{ $session->title }}</h4>
            <div class="text-muted small">
                Tanggal Pemeriksaan: {{ $session->session_date->format('d F Y') }}
                • Dibuat oleh: {{ $session->creator->name ?? 'Admin' }}
                @if($session->adjusted_at)
                    • Disesuaikan oleh: {{ $session->adjustedByUser->name ?? 'Admin' }} ({{ $session->adjusted_at->format('d/m/Y H:i') }})
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.stock_opname.print_worksheet', $session) }}" target="_blank" class="btn btn-outline-vow btn-sm">
                <i class="bi bi-printer" aria-hidden="true"></i>
                <span>Cetak Lembar Fisik</span>
            </a>
            <a href="{{ route('admin.stock_opname.export', ['session' => $session, 'format' => 'pdf']) }}" class="btn btn-outline-vow btn-sm">
                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                <span>PDF</span>
            </a>
            <a href="{{ route('admin.stock_opname.export', ['session' => $session, 'format' => 'excel']) }}" class="btn btn-outline-vow btn-sm">
                <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                <span>Excel</span>
            </a>

            @if($session->status !== \App\Models\StockOpnameSession::STATUS_ADJUSTED)
                @if($session->status !== \App\Models\StockOpnameSession::STATUS_COMPLETED)
                    <form action="{{ route('admin.stock_opname.complete', $session) }}" method="POST" class="d-inline" data-confirm-message="Tandai penghitungan fisik sesi ini selesai?" data-confirm-label="Ya, Tandai Selesai" data-confirm-variant="btn-primary">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-check2-all me-1"></i> Tandai Selesai Hitung
                        </button>
                    </form>
                @endif

                <!-- Button to Trigger Adjustment Modal -->
                <button type="button" class="btn btn-primary-vow btn-sm" data-bs-toggle="modal" data-bs-target="#adjustStockModal">
                    <i class="bi bi-sliders me-1"></i> Terapkan Penyesuaian Stok
                </button>
            @else
                <span class="badge bg-success py-2 px-3 rounded-pill fs-6">
                    <i class="bi bi-check-circle-fill me-1"></i> Stok Telah Disesuaikan ke Sistem
                </span>
            @endif
        </div>
    </div>
</div>

<!-- Metrics Summary Ribbon -->
<div class="row g-3 mb-4">
    <div class="col-xl-2 col-md-4 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold">TOTAL SKU</span>
            <h4 class="fw-bold my-1 text-dark">{{ $stats['total_sku'] }}</h4>
            <div class="small text-muted">{{ $stats['counted_sku'] }} dihitung</div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold">SKU COCOK (0)</span>
            <h4 class="fw-bold my-1 text-secondary">{{ $stats['match_sku'] }}</h4>
            <div class="small text-muted">Akurasi sempurna</div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold">SKU LEBIH (+)</span>
            <h4 class="fw-bold my-1 text-success">+{{ $stats['surplus_sku'] }}</h4>
            <div class="small text-success fw-semibold">+{{ $stats['total_surplus_units'] }} unit</div>
        </div>
    </div>

    <div class="col-xl-2 col-md-4 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold">SKU KURANG (-)</span>
            <h4 class="fw-bold my-1 text-danger">-{{ $stats['deficit_sku'] }}</h4>
            <div class="small text-danger fw-semibold">{{ $stats['total_deficit_units'] }} unit</div>
        </div>
    </div>

    <div class="col-xl-3 col-md-4 col-6">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold">TOTAL FISIK VS SISTEM</span>
            <h4 class="fw-bold my-1 text-dark">
                {{ $stats['total_physical_units'] }} <span class="fs-6 fw-normal text-muted">/ {{ $stats['total_system_units'] }}</span>
            </h4>
            <div class="small text-muted">Total unit persediaan</div>
        </div>
    </div>

    <div class="col-xl-3 col-md-4 col-12">
        <div class="p-3 bg-white rounded-4 border shadow-sm text-center">
            <span class="text-muted small fw-bold">NILAI SELISIH BERSIH (HPP)</span>
            <h4 class="fw-bold my-1 {{ $stats['net_discrepancy_value'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $stats['net_discrepancy_value'] >= 0 ? '+' : '' }}Rp {{ number_format($stats['net_discrepancy_value'], 0, ',', '.') }}
            </h4>
            <div class="small text-muted">Berdasarkan HPP modal</div>
        </div>
    </div>
</div>

<!-- Worksheet Filter & Search -->
<div class="bg-white rounded-4 border shadow-sm p-3 mb-4">
    <form action="{{ route('admin.stock_opname.worksheet', $session) }}" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari SKU, nama pakaian anak, ukuran...">
            </div>
        </div>

        <div class="col-md-4">
            <select name="diff_status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Kondisi Selisih</option>
                <option value="surplus" {{ request('diff_status') === 'surplus' ? 'selected' : '' }}>Hanya Kelebihan Fisik (+)</option>
                <option value="deficit" {{ request('diff_status') === 'deficit' ? 'selected' : '' }}>Hanya Kekurangan Fisik (-)</option>
                <option value="match" {{ request('diff_status') === 'match' ? 'selected' : '' }}>Hanya yang Cocok (0)</option>
                <option value="uncounted" {{ request('diff_status') === 'uncounted' ? 'selected' : '' }}>Belum Dihitung</option>
            </select>
        </div>

        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary-vow w-100">Cari</button>
            <a href="{{ route('admin.stock_opname.worksheet', $session) }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Interactive Counting Form -->
<form action="{{ route('admin.stock_opname.save_counts', $session) }}" method="POST" id="worksheetForm">
    @csrf
    <div class="bg-white rounded-4 border shadow-sm p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
            <h5 class="fw-bold mb-0">Tabel Lembar Kerja Fisik (Worksheet)</h5>
            @if($session->status !== \App\Models\StockOpnameSession::STATUS_ADJUSTED)
                <button type="submit" class="btn btn-primary-vow btn-sm d-flex align-items-center gap-1 shadow-sm">
                    <i class="bi bi-save"></i>
                    <span>Simpan Hasil Hitung Fisik</span>
                </button>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="worksheetTable">
                <thead class="text-muted small text-uppercase" style="border-bottom: 2px solid var(--iv-border);">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th>SKU & Produk</th>
                        <th>Ukuran / Warna</th>
                        <th>Lokasi Rak</th>
                        <th class="text-center" style="width: 110px;">Stok Sistem</th>
                        <th class="text-center" style="width: 140px;">Hasil Hitung Fisik</th>
                        <th class="text-center" style="width: 110px;">Selisih (Unit)</th>
                        <th>HPP Satuan</th>
                        <th>Nilai Selisih (Rp)</th>
                        <th>Catatan Temuan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $index => $item)
                        @php
                            $variant = $item->productVariant;
                            $diffClass = '';
                            if ($item->physical_count !== null) {
                                if ($item->difference_units > 0) $diffClass = 'diff-surplus';
                                elseif ($item->difference_units < 0) $diffClass = 'diff-deficit';
                                else $diffClass = 'diff-match';
                            }
                        @endphp
                        <tr class="item-row" data-cost="{{ $item->cost_price }}" data-system="{{ $item->system_stock }}">
                            <td class="text-muted small">{{ $items->firstItem() + $index }}</td>
                            <td>
                                <div class="font-monospace fw-bold small text-dark">{{ $variant->sku }}</div>
                                <div class="fw-semibold small text-truncate" style="max-width: 220px;">
                                    {{ $variant->product->name ?? '-' }}
                                </div>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $variant->size }}</div>
                                <div class="d-flex align-items-center gap-1 mt-1">
                                    <span class="color-swatch-dot" style="background-color: {{ $variant->color_code ?? '#ccc' }}; width: 12px; height: 12px;"></span>
                                    <span class="text-muted small" style="font-size: 0.75rem;">{{ $variant->color }}</span>
                                </div>
                            </td>
                            <td class="small text-muted">
                                {{ $item->location->code ?? 'Rak Toko' }}
                            </td>
                            <td class="text-center fw-bold fs-6 system-stock-cell">
                                {{ $item->system_stock }}
                            </td>
                            <td class="text-center">
                                @if($session->status === \App\Models\StockOpnameSession::STATUS_ADJUSTED)
                                    <span class="fw-bold fs-6">{{ $item->physical_count ?? 'Belum dihitung' }}</span>
                                @else
                                    <input type="number"
                                           name="items[{{ $item->id }}][physical_count]"
                                           value="{{ old("items.{$item->id}.physical_count", $item->physical_count !== null ? $item->physical_count : '') }}"
                                           min="0"
                                           step="1"
                                           inputmode="numeric"
                                           class="form-control form-control-sm text-center fw-bold physical-input"
                                           placeholder="0+"
                                           aria-label="Hitung fisik {{ $variant->sku }}"
                                           data-item-id="{{ $item->id }}">
                                @endif
                            </td>
                            <td class="text-center diff-cell {{ $diffClass }}">
                                <span class="diff-units-label fs-6">
                                    @if($item->physical_count !== null)
                                        {{ $item->difference_units > 0 ? '+' : '' }}{{ $item->difference_units }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </td>
                            <td class="small text-muted">
                                Rp {{ number_format($item->cost_price, 0, ',', '.') }}
                            </td>
                            <td class="diff-val-cell fw-bold small">
                                @if($item->physical_count !== null)
                                    <span class="{{ $item->difference_value >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $item->difference_value >= 0 ? '+' : '' }}Rp {{ number_format($item->difference_value, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($session->status === \App\Models\StockOpnameSession::STATUS_ADJUSTED)
                                    <span class="small text-muted">{{ $item->notes ?? '-' }}</span>
                                @else
                                    <input type="text" name="items[{{ $item->id }}][notes]" maxlength="255" value="{{ old("items.{$item->id}.notes", $item->notes) }}" class="form-control form-control-sm" placeholder="Catatan fisik...">
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                Tidak ada SKU yang cocok dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>{{ $items->links('pagination::bootstrap-5') }}</div>
            @if($session->status !== \App\Models\StockOpnameSession::STATUS_ADJUSTED)
                <button type="submit" class="btn btn-primary-vow btn-sm">
                    <i class="bi bi-save me-1"></i> Simpan Hasil Hitung Fisik
                </button>
            @endif
        </div>
    </div>
</form>

<!-- Modal Konfirmasi Penyesuaian Stok (Adjust Stock) -->
<div class="modal fade" id="adjustStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0">
            <form action="{{ route('admin.stock_opname.adjust', $session) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-sliders text-success me-1"></i> Konfirmasi Penyesuaian Saldo Stok
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info border-0 rounded-4 small mb-3">
                        <div class="fw-bold mb-1"><i class="bi bi-info-circle me-1"></i> Apa yang terjadi saat penyesuaian dieksekusi?</div>
                        <ul class="mb-0 ps-3">
                            <li>Saldo stok fisik sistem akan diperbarui mengikuti hasil hitung fisik sesi #{{ $session->session_number }}.</li>
                            <li>Tercatat mutasi persediaan resmi bertipe <strong>Koreksi Stock Opname</strong> untuk setiap selisih.</li>
                            <li>Sesi stock opname ini akan berstatus <strong>Telah Disesuaikan (Adjusted)</strong> dan tidak dapat diubah lagi.</li>
                            <li>Proses ini dijamin <strong>Idempotent</strong> dan tidak dapat dieksekusi dua kali.</li>
                        </ul>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Total Selisih Unit:</span>
                            <span class="fw-bold {{ $stats['total_discrepancy_units'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $stats['total_discrepancy_units'] >= 0 ? '+' : '' }}{{ $stats['total_discrepancy_units'] }} unit
                            </span>
                        </div>
                        <div class="d-flex justify-content-between small">
                            <span>Total Nilai Selisih HPP:</span>
                            <span class="fw-bold {{ $stats['net_discrepancy_value'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $stats['net_discrepancy_value'] >= 0 ? '+' : '' }}Rp {{ number_format($stats['net_discrepancy_value'], 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="adjustReasonInput" class="form-label small fw-bold">Alasan Penyesuaian Stok (Maks. 255 karakter, Wajib) <span class="text-danger">*</span></label>
                        <textarea id="adjustReasonInput" name="reason" rows="3" maxlength="255" class="form-control" required placeholder="Contoh: Penyesuaian hasil stock opname fisik rak">{{ old('reason') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-vow btn-sm">
                        Ya, Terapkan Penyesuaian Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Live Discrepancy Calculation on Input
    document.querySelectorAll('.physical-input').forEach(input => {
        input.addEventListener('input', function() {
            const row = this.closest('.item-row');
            const systemStock = parseInt(row.getAttribute('data-system')) || 0;
            const costPrice = parseFloat(row.getAttribute('data-cost')) || 0;
            const diffCell = row.querySelector('.diff-cell');
            const diffLabel = row.querySelector('.diff-units-label');
            const diffValCell = row.querySelector('.diff-val-cell');

            if (this.value === '') {
                diffCell.className = 'text-center diff-cell';
                diffLabel.textContent = '-';
                diffValCell.innerHTML = '<span class="text-muted">-</span>';
                return;
            }

            if (!/^\d+$/.test(this.value.trim())) {
                diffCell.className = 'text-center diff-cell diff-deficit';
                diffLabel.textContent = 'Invalid';
                diffValCell.innerHTML = '<span class="text-danger">Angka bulat &ge; 0</span>';
                return;
            }

            const physicalVal = parseInt(this.value, 10);
            const diff = physicalVal - systemStock;
            const diffVal = diff * costPrice;

            diffCell.classList.remove('diff-surplus', 'diff-deficit', 'diff-match');
            if (diff > 0) {
                diffCell.classList.add('diff-surplus');
                diffLabel.textContent = '+' + diff;
                diffValCell.innerHTML = `<span class="text-success">+Rp ${diffVal.toLocaleString('id-ID')}</span>`;
            } else if (diff < 0) {
                diffCell.classList.add('diff-deficit');
                diffLabel.textContent = diff;
                diffValCell.innerHTML = `<span class="text-danger">-Rp ${Math.abs(diffVal).toLocaleString('id-ID')}</span>`;
            } else {
                diffCell.classList.add('diff-match');
                diffLabel.textContent = '0';
                diffValCell.innerHTML = `<span class="text-muted">Rp 0</span>`;
            }
        });
    });
</script>
@endpush
