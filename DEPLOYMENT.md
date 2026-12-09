# PANDUAN DEPLOYMENT PRODUCTION — IT'S VOW
## Sistem Informasi Stock Opname & Toko Online Berbasis Web

Dokumentasi ini disusun untuk memandu deployment website **It's Vow** ke server production (VPS Ubuntu/Debian, cPanel/Shared Hosting, atau Cloud Server seperti AWS/DigitalOcean).

---

## 1. SPESIFIKASI & KEBUTUHAN SERVER

### A. Kebutuhan Perangkat Lunak
- **Sistem Operasi**: Linux Ubuntu 22.04 LTS / 24.04 LTS (disarankan) atau CloudLinux / AlmaLinux
- **Web Server**: Nginx (direkomendasikan) atau Apache 2.4+
- **PHP**: Versi **8.2** atau **8.3**
- **Database**: MySQL **8.0+** atau MariaDB **10.6+**
- **Node.js & NPM**: Node 18+ LTS (jika melakukan build asset di server)
- **Composer**: Versi 2.x

### B. Ekstensi PHP yang Wajib Aktif
Pastikan ekstensi berikut terpasang dan aktif di `php.ini`:
```text
bcmath, ctype, curl, dom, fileinfo, gd, json, mbstring, openssl, pdo, pdo_mysql, tokenizer, xml, zip
```

Untuk Ubuntu/Debian:
```bash
sudo apt update
sudo apt install -y php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-bcmath php8.3-curl php8.3-gd php8.3-zip unzip nginx mysql-server git
```

---

## 2. DOMAIN & SERTIFIKAT SSL (HTTPS)

### A. Domain Pointing (DNS)
Arahkan **A Record** dari domain utama dan subdomain ke IP publik server Anda:
- Host `@` -> `IP_SERVER_ANDA`
- Host `www` -> `IP_SERVER_ANDA`

### B. Konfigurasi HTTPS dengan Let's Encrypt (Certbot)
Gunakan Certbot untuk mengamankan domain dengan SSL gratis yang diperbarui otomatis:
```bash
sudo apt install certbot python3-certbot-nginx -y
sudo certbot --nginx -d itsvow.com -d www.itsvow.com
```

---

## 3. KONFIGURASI WEB SERVER (NGINX)

Buat file konfigurasi vhost di `/etc/nginx/sites-available/itsvow.conf`:

```nginx
server {
    listen 80;
    server_name itsvow.com www.itsvow.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name itsvow.com www.itsvow.com;

    # SSL Certificates
    ssl_certificate /etc/letsencrypt/live/itsvow.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/itsvow.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;

    # Root Document Pointing to /public
    root /var/www/itsvow/public;
    index index.php index.html;

    charset utf-8;
    client_max_body_size 20M;

    # Security Headers & Forwarded Header Sanitization
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Content-Security-Policy "frame-ancestors 'self'" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_param HTTP_X_FORWARDED_HOST "";
        fastcgi_param HTTP_X_FORWARDED_FOR $remote_addr;
        fastcgi_param HTTP_X_FORWARDED_PROTO $scheme;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan konfigurasi dan restart Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/itsvow.conf /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 4. DEPLOYMENT APLIKASI STEP-BY-STEP

### Langkah 1: Clone Repository
```bash
cd /var/www
git clone https://github.com/your-org/its-vow.git itsvow
cd /var/www/itsvow
```

### Langkah 2: Install Dependensi PHP
Jalankan composer tanpa dependensi development untuk kecepatan dan keamanan:
```bash
composer install --no-dev --optimize-autoloader
```

### Langkah 3: Konfigurasi File Environment `.env`
Salin template `.env.example` ke `.env`:
```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan parameter produksi di dalam file `.env`:
```ini
APP_NAME="It's Vow"
APP_ENV=production
APP_KEY=base64:GENERATE_DENGAN_ARTISAN_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://itsvow.com
SESSION_SECURE_COOKIE=true
# Kosongkan jika PHP-FPM menerima koneksi langsung dari Nginx lokal; isi IP reverse proxy tepercaya (mis. Cloudflare/ALB) jika berada di belakang proxy eksternal:
TRUSTED_PROXIES=

LOG_CHANNEL=daily
LOG_LEVEL=error

# Database Production
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=itsvow_prod
DB_USERNAME=itsvow_user
DB_PASSWORD=GantiDenganPasswordDatabaseYangSangatKuat123!

# Email SMTP (Contoh Gmail / Mailgun / cPanel)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=itsvow.official@gmail.com
MAIL_PASSWORD=xxxx-xxxx-xxxx-xxxx
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="no-reply@itsvow.com"
MAIL_FROM_NAME="It's Vow Kids Apparel"

# Google OAuth 2.0 Credentials
GOOGLE_CLIENT_ID=GANTI_DENGAN_GOOGLE_CLIENT_ID_PRODUKSI
GOOGLE_CLIENT_SECRET=GANTI_DENGAN_GOOGLE_CLIENT_SECRET_PRODUKSI
GOOGLE_REDIRECT_URI=https://itsvow.com/auth/google/callback

# Midtrans Production Gateway
MIDTRANS_SERVER_KEY=Mid-server-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=Mid-client-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_IS_PRODUCTION=true
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
```

### Langkah 4: Migration & Pembuatan Akun Admin
Jalankan migrasi tabel database:
```bash
php artisan migrate --force
```

> **PENTING:** **Jangan** jalankan `php artisan db:seed --force` di production (`DatabaseSeeder` sengaja diblokir di `APP_ENV=production` karena berisi akun demo dengan password default).

Buat akun Admin utama secara **interaktif** (hindari mengirim `--password=` sebagai argumen CLI agar tidak tercatat di `ps`/shell history):
```bash
php artisan make:admin --name="Super Admin It's Vow" --email="admin@itsvow.com"
```

### Langkah 5: Storage Symlink & File Permissions
Buat symlink publik untuk direktori upload gambar produk:
```bash
php artisan storage:link
```

Atur kepemilikan dan hak akses direktori storage dan cache agar dapat ditulis oleh proses web server (`www-data`):
```bash
sudo chown -R www-data:www-data /var/www/itsvow
sudo chmod -R 775 /var/www/itsvow/storage /var/www/itsvow/bootstrap/cache
```

### Langkah 6: Optimasi Cache Laravel Production
Jalankan perintah optimasi untuk mempercepat respon aplikasi hingga 3-5x lipat:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 5. PENGATURAN LAYANAN EKSTERNAL

### A. Konfigurasi Google Cloud Console (OAuth 2.0)
1. Buka [Google Cloud Console](https://console.cloud.google.com/).
2. Buat project baru bernama `It's Vow Production`.
3. Buka menu **APIs & Services** > **OAuth consent screen**.
   - User Type: **External**
   - App Name: `It's Vow`
   - User support email & Developer contact: Masukkan email admin.
   - Scopes: Tambahkan `.../auth/userinfo.email` dan `.../auth/userinfo.profile`.
4. Buka menu **Credentials** > **Create Credentials** > **OAuth client ID**.
   - Application type: **Web application**.
   - Name: `It's Vow Web Client`.
   - **Authorized JavaScript origins**:
     - `https://itsvow.com`
     - `https://www.itsvow.com`
   - **Authorized redirect URIs**:
     - `https://itsvow.com/auth/google/callback`
     - `https://www.itsvow.com/auth/google/callback`
5. Salin **Client ID** dan **Client Secret** ke file `.env` di server.

### B. Konfigurasi Midtrans Payment Gateway
1. Login ke [Dashboard Midtrans MAP](https://dashboard.midtrans.com/).
2. Pastikan mode diubah ke **Production** (atau Sandbox untuk pengujian).
3. Buka menu **Settings** > **Access Keys**:
   - Salin **Merchant ID**, **Client Key**, dan **Server Key**.
   - Tempelkan ke variabel `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `MIDTRANS_IS_PRODUCTION=true` pada `.env`.
4. Buka menu **Settings** > **Configuration**:
   - **Payment Notification URL**: Isi dengan URL webhook publik:
     `https://itsvow.com/webhook/midtrans`
   - **Finish Redirect URL**: `https://itsvow.com/orders`
   - **Unfinish Redirect URL**: `https://itsvow.com/orders`
   - **Error Redirect URL**: `https://itsvow.com/orders`

---

## 6. OTOMASI SCHEDULER & CRON JOB

Jalankan perintah cron pada user `www-data` agar sistem otomatis membatalkan pesanan kedaluwarsa dan melepas reservasi stok:
```bash
sudo crontab -u www-data -e
```
Tambahkan baris berikut di akhir file:
```cron
* * * * * cd /var/www/itsvow && php artisan schedule:run >> /dev/null 2>&1
```

---

## 7. BACKUP DATABASE & RECOVERY

### A. Backup Otomatis Harian (MySQL Dump)
Buat script backup di `/usr/local/bin/backup-itsvow.sh`:
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/itsvow"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
mkdir -p $BACKUP_DIR
mysqldump -u itsvow_user -p'PasswordKuatDatabase' itsvow_prod | gzip > $BACKUP_DIR/db_backup_$TIMESTAMP.sql.gz
# Hapus backup yang lebih tua dari 14 hari
find $BACKUP_DIR -type f -name "*.sql.gz" -mtime +14 -exec rm {} \;
```
Beri izin eksekusi dan jadwalkan cron setiap jam 02:00 malam:
```bash
sudo chmod +x /usr/local/bin/backup-itsvow.sh
(crontab -l 2>/dev/null; echo "0 2 * * * /usr/local/bin/backup-itsvow.sh") | crontab -
```

### B. Recovery dari Backup
Jika terjadi kendala sistem:
```bash
gunzip < /var/backups/itsvow/db_backup_YYYYMMDD_HHMMSS.sql.gz | mysql -u itsvow_user -p itsvow_prod
```

---

## 8. CHECKLIST SEBELUM GO-LIVE PRODUCTION

| No | Komponen Checklist | Status | Catatan |
|---|---|---|---|
| 1 | `APP_DEBUG=false` & `APP_ENV=production` | WAJIB | Mencegah kebocoran stack trace error |
| 2 | SSL/HTTPS terpasang & sertifikat valid | WAJIB | Let's Encrypt / Cloudflare |
| 3 | Storage directory permissions 775 | WAJIB | `chown -R www-data:www-data storage` |
| 4 | `php artisan storage:link` aktif | WAJIB | Agar foto produk muncul |
| 5 | Akun Admin pertama dibuat via `make:admin` | WAJIB | Password kuat unik |
| 6 | Midtrans Production Server Key disetel | WAJIB | Webhook URL terverifikasi di portal Midtrans |
| 7 | Google OAuth Redirect URI cocok | WAJIB | Cocok dengan domain HTTPS |
| 8 | SMTP pengiriman email teruji | WAJIB | Coba daftar akun & reset password |
| 9 | Cache Laravel diaktifkan | WAJIB | `config:cache`, `route:cache`, `view:cache` |
| 10 | Cron job scheduler terpasang | WAJIB | Untuk auto-release reservasi stok |
