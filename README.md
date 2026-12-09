# Booking Villa — Villa Dieng Pilihan

Platform reservasi villa privat Dataran Tinggi Dieng berbasis **Laravel 13**, **MySQL**, **Alpine.js**, dan **Tailwind CSS v4** dengan alur pemesanan langsung via WhatsApp, kalender ketersediaan real-time (Check-in 14.00 WIB · Check-out 12.00 WIB), manajemen booking manual, arsip dokumen KTP terenkripsi, dan log audit terstruktur.

## Fitur Utama
- **Halaman Publik:** Beranda, Katalog Villa (filter tanggal, jumlah tamu, fasilitas, sorting, pagination), Detail Villa (kalender harga harian, kalkulasi quote, form draft booking + WhatsApp), Tentang, Kebijakan, Kontak, halaman error custom (`401–503`), dan floating WhatsApp concierge.
- **Dashboard Operasional (`/admin`):** Ringkasan Operasional real-time (omzet, okupansi, performa per villa, antrian Perlu Tindakan), Daftar Booking & Booking Manual (anti double-booking atomik), Kalender Villa, Kelola Villa + foto WebP otomatis + override harga musiman + blokir tanggal, Master Fasilitas, Data Tamu & Dokumen KTP terenkripsi (signed URL + audit trail), Follow-Up WA (`B1–B12`), serta Log Aktivitas Global & Audit KTP.

## Syarat Server (aaPanel / VPS)
- **PHP:** `>= 8.3` (ekstensi: `fileinfo`, `gd`, `mbstring`, `pdo_mysql`, `openssl`, `curl`, `zip`, `opcache`)
- **Database:** MySQL 8.0+ / MariaDB 10.6+
- **Web Server:** Nginx/Apache dengan document root mengarah ke `/public`

## Deploy Cepat di aaPanel
```bash
git clone https://github.com/ArkinMelvianDwiansyah/booking-villa.git .
cp .env.example .env
# Edit .env (APP_ENV=production, APP_DEBUG=false, APP_URL=https://villa.jalaninweb.com, DB_DATABASE=villa_dieng, DB_USERNAME, DB_PASSWORD)
composer install --no-dev --optimize-autoloader
php artisan key:generate
php artisan storage:link
php artisan migrate --force
chown -R www:www storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
php artisan optimize
```

## Pengujian Lokal
```bash
php artisan test
```
