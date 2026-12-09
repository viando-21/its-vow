# It's Vow — Stock Opname & Online Store System

> **Sistem Informasi Persediaan, Manajemen Stock Opname, dan Penjualan Online Berbasis Web**  
> Didesain khusus untuk brand pakaian anak modern **It's Vow**.

---

## 📖 Ringkasan Proyek

**It's Vow** mengintegrasikan sistem inventaris fisik internal, sesi berkala stock opname, koreksi selisih stok bersistem ganda, dan etalase toko online (*storefront*) dengan *payment gateway* Midtrans Snap.

### Fitur Utama:
1. **Multi-Role & Autentikasi**: Administrator, Staf Gudang, dan Pelanggan (*Customer*) dengan pembatasan hak akses ketat (RBAC) dan perlindungan IDOR.
2. **Katalog Produk & Variasi Multi-Dimensi**: Mendukung variasi kombinasi ukuran (*Size*) dan warna (*Color*), SKU unik, threshold stok menipis, galeri gambar, dan kalkulasi harga jual dinamis.
3. **Formula Stok Konsisten**:
   - $\text{Stok Tersedia} = \text{Stok Fisik} - \text{Stok Direservasi}$
   - Setiap mutasi persediaan dicatat otomatis dalam buku besar (*Stock Movement Ledger*) dengan nomor referensi unik dan audit HPP (Harga Pokok Penjualan).
4. **Modul Stock Opname Terintegrasi**:
   - Snapshot stok acuan saat sesi opname dibuat.
   - Perhitungan selisih otomatis:
     $$\text{Selisih Unit} = \text{Stok Fisik} - \text{Stok Sistem}$$
     $$\text{Nilai Selisih} = \text{Selisih Unit} \times \text{HPP (Harga Pokok Per Unit)}$$
   - Persetujuan penyesuaian (*Stock Adjustment*) dengan penjaga idempotensi (*anti-double adjustment*).
   - Ekspor lembar kerja (*Worksheet*) Excel/CSV ber-BOM UTF-8 dan cetak laporan resmi ber-KOP.
5. **Etalase Belanja & Checkout Aman**:
   - Keranjang belanja berbasis sesi & pengguna terdaftar.
   - Reservasi stok otomatis saat *checkout* dengan batas waktu kedaluwarsa.
   - Pencegahan *overselling* menggunakan *database row locking* (`lockForUpdate`).
6. **Payment Gateway Midtrans Snap**:
   - Integrasi resmi Snap redirect & modal popup.
   - Verifikasi *signature key* SHA-512 pada *webhook notification*.
   - Pemotongan fisik stok otomatis dan pencatatan mutasi penjualan saat status `settlement`/`capture`.
   - Pelepasan reservasi stok otomatis saat pesanan `expire`, `cancel`, atau `deny`.
   - Idempoten: notifikasi webhook berulang tidak akan memotong stok dua kali.
7. **Laporan & Analitik**:
   - Dashboard KPI pendapatan, nilai valuasi stok modal vs jual, dan grafik mutasi stok.
   - Analitik perputaran produk (*Fast-Moving, Slow-Moving, Non-Moving*).
   - Laporan stok masuk, keluar, penjualan, dan pembayaran dengan filter tanggal serta ekspor CSV.

---

## 💻 Kebutuhan Lingkungan Sistem

- **PHP**: Versi 8.2 atau lebih baru (Diuji pada PHP 8.3.30 Win64 / Laragon).
- **Ekstensi PHP**: `pdo_mysql`, `curl`, `mbstring`, `openssl`, `fileinfo`, `gd`, `sqlite3` (untuk automated tests).
- **Web Server**: Apache / Nginx / PHP Built-in Server.
- **Database**: MySQL 8.0+ / MariaDB 10.4+.
- **Dependency Manager**: Composer 2.x.

---

## 🚀 Panduan Instalasi Cepat

### 1. Clone atau Salin Direktori Proyek
Pastikan proyek berada pada web root (misal `C:\laragon\www\OP Vows`).

### 2. Instalasi Dependensi PHP
Jalankan Composer untuk menginstal semua library yang dibutuhkan (termasuk SDK resmi Midtrans):
```bash
composer install
```

### 3. Konfigurasi Lingkungan (`.env`)
Salin file `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```
Generate Application Key:
```bash
php artisan key:generate
```

Sesuaikan parameter database di file `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=its_vow_db
DB_USERNAME=root
DB_PASSWORD=
```

Konfigurasikan kunci Midtrans Sandbox:
```env
MIDTRANS_SERVER_KEY=SB-Mid-server-DemoTestKeyVow2026
MIDTRANS_CLIENT_KEY=SB-Mid-client-DemoTestKeyVow2026
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
MIDTRANS_EXPIRY_MINUTES=60
```

### 4. Buat Database dan Jalankan Migrasi + Seeder
Buat database MySQL baru bernama `its_vow_db`, kemudian jalankan:
```bash
php artisan migrate --seed
```

### 5. Hubungkan Public Storage
Buat tautan simbolis (*symlink*) untuk berkas media & gambar produk:
```bash
php artisan storage:link
```

### 6. Menjalankan Server Lokal
Jalankan server pengembangan Laravel:
```bash
php artisan serve
```
Akses aplikasi melalui browser di: `http://localhost:8000`

---

## 🔑 Akun Bawaan Sistem (*Seed Data*)

| Role | Email | Password | Hak Akses |
|---|---|---|---|
| **Administrator** | `admin@itsvow.com` | `password` | Akses penuh dashboard admin, master produk, inventaris, stock opname, laporan, dan pengaturan toko. |
| **Customer 1** | `siti@example.com` | `password` | Pembelian online, riwayat pesanan pribadi, alamat default Surabaya. |
| **Customer 2** | `budi@example.com` | `password` | Pembelian online, pembayaran transaksi QRIS, riwayat pesanan pribadi. |

---

## 🧪 Menjalankan Automated Testing

Aplikasi dilengkapi dengan suite pengujian otomatis komprehensif menggunakan PHPUnit dan in-memory SQLite (sehingga tidak merusak basis data operasional MySQL):

```bash
php artisan test
```

Untuk menjalankan kelompok pengujian spesifik:
```bash
# Pengujian Otentikasi dan Otorisasi RBAC
php artisan test --filter=AuthAndAuthorizationTest

# Pengujian Produk, Inventaris, dan Formula Stok
php artisan test --filter=ProductAndInventoryTest

# Pengujian Alur Stock Opname & Koreksi Idempoten
php artisan test --filter=StockOpnameTest

# Pengujian Checkout, Reservasi, dan Signature Midtrans
php artisan test --filter=CheckoutAndPaymentTest

# Pengujian 5 Skenario Master Audit E2E & Sekuritas IDOR
php artisan test --filter=MasterAuditScenariosTest
```

---

## 🛡️ Pengujian Webhook Midtrans di Lingkungan Lokal

Untuk menguji alur webhook secara real-time dari Midtrans Sandbox Dashboard:
1. Gunakan tunnel publik seperti **ngrok**:
   ```bash
   ngrok http 8000
   ```
2. Salin URL publik ngrok (misal `https://abcd-123.ngrok-free.app`).
3. Masuk ke [Midtrans MAP Dashboard Sandbox](https://dashboard.sandbox.midtrans.com) > **Settings** > **Configuration**.
4. Isi **Payment Notification URL**:
   `https://abcd-123.ngrok-free.app/webhook/midtrans`
5. Lakukan uji coba pembayaran menggunakan Simulator Midtrans (BCA VA / Mandiri Bill / QRIS / GoPay).

---

## 📂 Struktur Direktori Utama

- `app/Http/Controllers/Admin/`: Controller operasional admin (Dashboard, Produk, Variasi, Gudang, Stock Opname, Mutasi Stok, Pesanan, Laporan, Analitik).
- `app/Http/Controllers/`: Controller storefront customer (Home, Katalog, Keranjang, Checkout, Pesanan, Midtrans Webhook).
- `app/Services/`:
  - `InventoryService.php`: Logika reservasi, pelepasan stok, pemotongan fisik, dan pencatatan buku besar mutasi stok.
  - `StockOpnameService.php`: Logika snapshot opname, perhitungan selisih unit & nilai rupiah HPP, serta eksekusi penyesuaian stok idempoten.
  - `MidtransService.php`: Integrasi Snap token, verifikasi signature SHA-512, pemrosesan status transaksi, dan rekonsiliasi.
  - `AnalyticsService.php`: Algoritma klasifikasi produk (*Fast, Slow, Non-Moving*).
- `resources/views/admin/`: Antarmuka panel administrasi modern berbasis Bootstrap 5.
- `resources/views/shop/`: Antarmuka katalog dan belanja publik It's Vow.
- `tests/Feature/`: Automated test suite yang mencakup 63 pengujian dengan 197 assertions valid.

---

## ⚖️ Lisensi
Aplikasi ini dikembangkan untuk keperluan operasional dan komersial brand **It's Vow**. Seluruh hak cipta dilindungi undang-undang.
