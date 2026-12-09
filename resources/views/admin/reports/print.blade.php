<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Resmi | It's Vow</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10pt; color: #1F2421; margin: 24px; }
        .header { border-bottom: 2px solid #0F6B66; padding-bottom: 8px; margin-bottom: 16px; }
        .title { font-size: 15pt; font-weight: bold; color: #1F2421; }
        .subtitle { font-size: 9.5pt; color: #59615D; }
        .meta-box { margin-bottom: 14px; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #999; padding: 6px 8px; font-size: 8.5pt; }
        th { background: #E6F2F1; text-align: left; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 18px;">
        <button onclick="window.print()" style="padding: 8px 18px; font-weight: bold; background: #0F6B66; color: white; border: none; border-radius: 6px; cursor: pointer;">
            Cetak / Simpan PDF
        </button>
        <button onclick="window.close()" style="padding: 8px 18px; margin-left: 8px; cursor: pointer;">Tutup</button>
    </div>

    <div class="header">
        <div class="title">IT'S VOW - SISTEM INFORMASI PERSEDIAAN &amp; PENJUALAN</div>
        <div class="subtitle">Laporan Resmi Operasional</div>
    </div>

    <div class="meta-box">
        <div><strong>Jenis Laporan:</strong> {{ strtoupper(str_replace('_', ' ', $reportType)) }}</div>
        <div><strong>Periode Data:</strong> {{ $startDate }} s/d {{ $endDate }}</div>
        <div><strong>Tanggal Dicetak:</strong> {{ date('d F Y, H:i') }} WIB</div>
    </div>

    @if($data['items']->isEmpty())
        <p style="padding: 16px; border: 1px solid #ccc; background: #fafafa;">Tidak ada data laporan untuk periode yang dipilih.</p>
    @elseif($reportType === 'current_stock')
        <table>
            <thead>
                <tr>
                    <th style="width: 25px;">No</th>
                    <th>SKU</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Ukuran</th>
                    <th>Warna</th>
                    <th class="text-center">Fisik</th>
                    <th class="text-center">Tersedia</th>
                    <th class="text-end">HPP Modal (Rp)</th>
                    <th class="text-end">Total HPP (Rp)</th>
                    <th class="text-end">Harga Jual (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $index => $item)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td style="font-family: monospace; font-weight: bold;">{{ $item->sku }}</td>
                        <td>{{ $item->product->name ?? '-' }}</td>
                        <td>{{ $item->product->category->name ?? '-' }}</td>
                        <td>{{ $item->size }}</td>
                        <td>{{ $item->color }}</td>
                        <td class="text-center fw-bold">{{ $item->physical_stock }}</td>
                        <td class="text-center">{{ $item->available_stock }}</td>
                        <td class="text-end">{{ number_format($item->cost_price, 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($item->physical_stock * (float) $item->cost_price, 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($item->price, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'sales')
        <table>
            <thead>
                <tr>
                    <th style="width: 25px;">No</th>
                    <th>Nomor Pesanan</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>SKU</th>
                    <th class="text-end">Total (Rp)</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $index => $order)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td style="font-family: monospace; font-weight: bold;">#{{ $order->order_number }}</td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->items->pluck('sku')->implode(', ') }}</td>
                        <td class="text-end fw-bold">{{ number_format($order->total_amount, 0, ',', '.') }}</td>
                        <td>{{ $order->payment_status_label }}</td>
                        <td>{{ $order->fulfillment_status_label }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'stock_in' || $reportType === 'stock_out')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Mutasi</th>
                    <th>Tanggal</th>
                    <th>Tipe</th>
                    <th>SKU</th>
                    <th>Lokasi / Rak</th>
                    <th class="text-center">Qty</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $index => $m)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $m->movement_number }}</td>
                        <td>{{ $m->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $m->type_label }}</td>
                        <td>{{ $m->productVariant->sku ?? '-' }}</td>
                        <td>{{ $m->warehouse->name ?? '-' }}{{ $m->location ? ' / ' . $m->location->code : '' }}</td>
                        <td class="text-center fw-bold">{{ $m->quantity }}</td>
                        <td>{{ $m->notes ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'stock_opname')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nomor Sesi</th>
                    <th>Tanggal</th>
                    <th>Lokasi / Rak</th>
                    <th>Judul</th>
                    <th>Status</th>
                    <th class="text-center">Selisih Unit</th>
                    <th class="text-end">Nilai Selisih (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $index => $s)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>#{{ $s->session_number }}</td>
                        <td>{{ $s->session_date->format('d/m/Y') }}</td>
                        <td>{{ $s->warehouse->name ?? '-' }}{{ $s->location ? ' / ' . $s->location->code : '' }}</td>
                        <td>{{ $s->title }}</td>
                        <td>{{ $s->status_label }}</td>
                        <td class="text-center">{{ $s->total_discrepancy_units }}</td>
                        <td class="text-end">{{ number_format($s->total_discrepancy_value, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'stock_adjustments')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Penyesuaian</th>
                    <th>Tanggal</th>
                    <th>Sesi Opname</th>
                    <th>Alasan</th>
                    <th class="text-center">Selisih Unit</th>
                    <th class="text-end">Nilai Selisih (Rp)</th>
                    <th>Disetujui Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $index => $a)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $a->adjustment_number }}</td>
                        <td>{{ $a->adjustment_date?->format('d/m/Y') }}</td>
                        <td>{{ $a->session->session_number ?? '-' }}</td>
                        <td>{{ $a->reason }}</td>
                        <td class="text-center">{{ $a->total_variance_units }}</td>
                        <td class="text-end">{{ number_format($a->total_variance_value, 0, ',', '.') }}</td>
                        <td>{{ $a->approver->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif($reportType === 'payments')
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Pesanan</th>
                    <th>Midtrans TRX ID</th>
                    <th>Saluran</th>
                    <th class="text-end">Nominal (Rp)</th>
                    <th>Status</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['items'] as $index => $p)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>#{{ $p->order->order_number ?? '-' }}</td>
                        <td>{{ $p->midtrans_transaction_id ?? '-' }}</td>
                        <td>{{ $p->payment_channel_display }}</td>
                        <td class="text-end">{{ number_format($p->gross_amount, 0, ',', '.') }}</td>
                        <td>{{ strtoupper($p->transaction_status) }}</td>
                        <td>{{ $p->transaction_time ? $p->transaction_time->format('d/m/Y H:i') : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
