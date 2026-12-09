<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Hitung Fisik Stock Opname #{{ $session->session_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            color: #333;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .title {
            font-size: 16pt;
            font-weight: bold;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 15px;
        }
        .meta-table td {
            padding: 4px;
            font-size: 10pt;
        }
        .count-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .count-table th, .count-table td {
            border: 1px solid #777;
            padding: 6px 8px;
            font-size: 9pt;
        }
        .count-table th {
            background-color: #f2f2f2;
            text-align: left;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .box {
            width: 60px;
            height: 25px;
            border: 1px dashed #444;
            display: inline-block;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 8px 16px; font-weight: bold; background: #0F6B66; color: #fff; border: none; border-radius: 6px; cursor: pointer;">
            Cetak Lembar Hitung
        </button>
        <button onclick="window.close()" style="padding: 8px 16px; margin-left: 8px; cursor: pointer;">Tutup Jendela</button>
    </div>

    <div class="header">
        <div class="title">IT'S VOW - LEMBAR HITUNG FISIK STOCK OPNAME</div>
        <div>Sistem Persediaan & Manajemen Inventaris Pakaian Anak</div>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Nomor Sesi:</strong></td>
            <td style="width: 35%;">#{{ $session->session_number }}</td>
            <td style="width: 15%;"><strong>Lokasi Toko:</strong></td>
            <td style="width: 35%;">{{ $session->warehouse->name }}</td>
        </tr>
        <tr>
            <td><strong>Tanggal Opname:</strong></td>
            <td>{{ $session->session_date->format('d F Y') }}</td>
            <td><strong>Petugas Pemeriksa:</strong></td>
            <td>{{ $session->creator->name ?? 'Tim Audit Toko' }}</td>
        </tr>
        @if($session->notes)
            <tr>
                <td><strong>Instruksi:</strong></td>
                <td colspan="3">{{ $session->notes }}</td>
            </tr>
        @endif
    </table>

    <table class="count-table">
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">No</th>
                <th style="width: 140px;">SKU</th>
                <th>Nama Produk</th>
                <th style="width: 80px;">Ukuran</th>
                <th style="width: 90px;">Warna</th>
                <th style="width: 80px;">Lokasi Rak</th>
                <th style="width: 80px;" class="text-center">Stok Sistem</th>
                <th style="width: 100px;" class="text-center">Hitung Fisik (Pcs)</th>
                <th style="width: 140px;">Catatan Lapangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($session->items as $index => $item)
                @php $variant = $item->productVariant; @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td style="font-family: monospace; font-weight: bold;">{{ $variant->sku }}</td>
                    <td>{{ $variant->product->name ?? '-' }}</td>
                    <td>{{ $variant->size }}</td>
                    <td>{{ $variant->color }}</td>
                    <td>{{ $item->location->code ?? 'Rak Toko' }}</td>
                    <td class="text-center" style="font-weight: bold;">{{ $item->system_stock }}</td>
                    <td class="text-center">
                        <div class="box"></div>
                    </td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 40px; display: flex; justify-content: space-between;">
        <div style="text-align: center; width: 200px;">
            <p>Petugas Penghitung Fisik,</p>
            <br><br><br>
            <p>( .................................................... )</p>
        </div>
        <div style="text-align: center; width: 200px;">
            <p>Kepala Toko / Pemilik,</p>
            <br><br><br>
            <p>( .................................................... )</p>
        </div>
    </div>
</body>
</html>
