<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="text-muted small text-uppercase">
            <tr>
                <th>SKU</th>
                <th>Produk</th>
                <th>Ukuran / Warna</th>
                <th class="text-center">Stok Fisik</th>
                <th class="text-center">Stok Tersedia</th>
                <th class="text-center">Unit Terjual</th>
                <th>Total Penjualan (Rp)</th>
                <th>Laba Kotor (Rp)</th>
                <th>Penjualan Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="font-monospace fw-bold small text-dark">{{ $item['sku'] }}</td>
                    <td>
                        <div class="fw-semibold small text-truncate" style="max-width: 200px;">{{ $item['product_name'] }}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">{{ $item['category_name'] }}</div>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">{{ $item['size'] }}</span>
                        <span class="badge bg-light text-dark border">{{ $item['color'] }}</span>
                    </td>
                    <td class="text-center fw-bold">{{ $item['current_physical_stock'] }}</td>
                    <td class="text-center">
                        <span class="badge {{ $item['current_available_stock'] <= 0 ? 'bg-danger' : 'bg-light text-dark border' }}">
                            {{ $item['current_available_stock'] }}
                        </span>
                    </td>
                    <td class="text-center fw-bold fs-6">
                        <span class="badge {{ $badge }} px-3 py-1">
                            {{ $item['units_sold'] }} pcs
                        </span>
                    </td>
                    <td class="fw-semibold small">
                        Rp {{ number_format($item['total_revenue'], 0, ',', '.') }}
                    </td>
                    <td class="fw-bold text-success small">
                        +Rp {{ number_format($item['gross_profit'], 0, ',', '.') }}
                    </td>
                    <td class="small text-muted">
                        {{ $item['last_sold_at'] ?? 'Belum pernah' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        Tidak ada SKU pada kategori ini untuk periode terpilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
