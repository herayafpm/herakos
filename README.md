<img src="public/images/logo/herakos-og.png" alt="Herakos — aplikasi manajemen kos & kontrakan multi-properti" width="100%">

# Herakos

**Aplikasi manajemen kos & kontrakan multi-properti** untuk pemilik, staf, dan penghuni: website publik + booking online, dashboard multi-properti dengan izin per staf, portal penghuni, QRIS nominal dinamis, tagihan otomatis, pengeluaran, dan laporan keuangan berbasis kas.

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![React](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)](https://react.dev)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-v3-9553E9)](https://inertiajs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Tests](https://img.shields.io/badge/tests-80_passing-brightgreen)](#pengujian--kualitas-kode)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

**Herakos** membantu pengelola kos dan kontrakan mengelola beberapa properti dari satu tempat: memasarkan properti lewat website publik yang ramah SEO, menerima booking online dengan DP, menerima pembayaran lewat QRIS dinamis atau transfer bank, mengelola kontrak, tagihan, dan pengeluaran, sampai menyajikan laporan laba-rugi kas dan audit aktivitas staf.

> Frontend hybrid: **Blade + Tailwind CSS + Alpine.js** untuk website publik (cepat & SEO-friendly), **Inertia.js + React 19 + TypeScript + Tailwind CSS** untuk dashboard dan portal. Tanpa SSR dan tanpa Node permanen di server — cocok untuk **shared hosting cPanel**.

## Daftar Isi

- [Tangkapan Layar](#tangkapan-layar)
- [Fitur Utama](#fitur-utama)
- [Teknologi](#teknologi)
- [Kebutuhan Sistem](#kebutuhan-sistem)
- [Instalasi Lokal](#instalasi-lokal)
- [Kredensial Demo](#kredensial-demo)
- [Menjalankan Aplikasi & Scheduler](#menjalankan-aplikasi--scheduler)
- [Pengujian & Kualitas Kode](#pengujian--kualitas-kode)
- [Ekspor Laporan](#ekspor-laporan)
- [Struktur Proyek](#struktur-proyek)
- [Dokumentasi](#dokumentasi)
- [Deployment](#deployment)
- [Kontribusi](#kontribusi)
- [Keamanan](#keamanan)
- [Lisensi](#lisensi)

## Tangkapan Layar

Semua tangkapan layar diambil dari data demo (`php artisan migrate:fresh --seed`) pada tampilan desktop 1440×900. Lihat semua di [`docs/screenshots`](docs/screenshots).

![Beranda website publik Herakos](docs/screenshots/01-beranda.jpg)

| Dashboard pengelola | Laporan keuangan berbasis kas |
| --- | --- |
| ![Dashboard Herakos](docs/screenshots/07-dashboard.jpg) | ![Laporan keuangan Herakos](docs/screenshots/14-laporan.jpg) |
| **Booking online & pembayaran DP via QRIS dinamis** | **QRIS dinamis per properti (khusus owner)** |
| ![Halaman booking DP](docs/screenshots/04-booking-dp.jpg) | ![Kelola QRIS dinamis](docs/screenshots/15-qris.jpg) |
| **Portal penghuni — tagihan & pembayaran** | **Detail properti & unit (website publik)** |
| ![Portal penghuni](docs/screenshots/20-portal-tagihan-bayar.jpg) | ![Detail properti dan daftar unit](docs/screenshots/03b-detail-unit.jpg) |

| Tampilan mobile | Manajemen properti |
| --- | --- |
| <img src="docs/screenshots/06-beranda-mobile.jpg" alt="Beranda Herakos di ponsel" width="260"> | ![Kelola properti](docs/screenshots/08-properti.jpg) |

## Fitur Utama

### Website publik (tanpa login)
- Beranda dengan pencarian cepat, statistik, dan properti unggulan.
- Katalog properti dengan filter kata kunci, jenis (kos / kontrakan / campuran), kota, dan harga maksimum.
- Detail properti: galeri foto, deskripsi, fasilitas, daftar unit beserta status ketersediaan, informasi DP, rekening resmi, tombol WhatsApp (`wa.me`), peta, serta form "Tanya / ingin survei".
- Halaman booking publik: rincian booking, hitung mundur hold slot, QRIS dinamis atau rekening transfer, unggah bukti DP, dan pembatalan.
- SEO: meta dinamis, Open Graph/Twitter Card, `sitemap.xml`, `robots.txt`, canonical, dan gambar OG Herakos.

### Booking online dengan DP
- Pengunjung memilih unit, tanggal mulai, dan durasi → slot ditahan sementara (`hold`, default 60 menit, dapat diatur per properti).
- DP nominal tetap atau persentase dari sewa periode pertama; DP **mengurangi sewa periode pertama** saat check-in.
- Anti-overbooking dengan pemeriksaan bentrok kontrak aktif & booking yang masih berlaku dalam transaksi terkunci (`lockForUpdate`).
- Alur status: `pending_payment → waiting_verification → confirmed → converted`, plus `rejected`, `expired`, `cancelled`.
- Staf memverifikasi atau menolak bukti DP secara manual; konversi ke kontrak (check-in) membuat penghuni, kontrak, dan tagihan pertama sekaligus mengalokasikan DP.

### Pembayaran: transfer manual, QRIS dinamis, tunai
- **Transfer bank** — unggah bukti (disimpan privat di `storage/app/private`), diverifikasi manual oleh staf.
- **QRIS nominal dinamis** per properti — owner menyimpan payload QRIS statis (tempel payload atau unggah gambar QRIS yang dibaca dengan `jsqr`). Server memvalidasi struktur TLV + CRC16, menyimpan payload terenkripsi, lalu saat pembayaran membuat payload dinamis: tag `01 = 12`, hapus tag tip `55–57`, isi tag `54` dengan nominal (DP atau sisa tagihan), dan hitung ulang CRC. **Konfirmasi pembayaran tetap manual** (tidak ada webhook/settlement otomatis).
- **Pencatatan pembayaran manual** (tunai/transfer/QRIS) langsung terverifikasi oleh staf berizin `payments.record`.
- Verifikasi pembayaran invoice memerlukan `payments.verify`; verifikasi DP booking dapat dilakukan dengan `bookings.verify` atau `payments.verify`.

### Multi-properti, staf & izin granular
- Owner (`role = manager`) mengelola seluruh properti; staf (`role = staff`) hanya mengakses properti yang ditugaskan.
- Preset per properti: **Admin Properti**, **Operasional**, **Keuangan**, dengan opsi izin granular per properti.
- Fitur khusus owner: staf & penugasan, rekening bank, QRIS, pembuatan/penghapusan properti, dan laporan audit staf.
- Undangan akun via tautan aktivasi (berlaku 7 hari) untuk staf dan penghuni.

### Properti, unit, penghuni & kontrak
- CRUD properti (kos / kontrakan / campuran) lengkap dengan foto, fasilitas, titik peta, publikasi, pengaturan booking & DP.
- CRUD unit: tipe sewa (per kamar / rumah utuh), siklus bulanan/tahunan, harga, deposit, luas, kapasitas, fasilitas, dan status operasional (`active`, `maintenance`, `inactive`).
- Penghuni: data kontak, KTP, alamat, catatan, serta undangan ke portal.
- Kontrak sewa: buat, lihat detail, akhiri kontrak (membatalkan tagihan belum dibayar untuk periode setelah hari ini).

### Tagihan, pengeluaran & laporan
- Generator tagihan otomatis (H-7 bulanan, H-30 tahunan) yang idempoten; tagihan dapat dibuat manual dari halaman Tagihan.
- Pengingat jatuh tempo via email: H-3, H, dan lewat jatuh tempo (diulang tiap 7 hari).
- Pengeluaran per properti dengan kategori (dapat ditambah) dan bukti opsional (privat).
- Laporan berbasis kas: pemasukan (DP dihitung **sekali**), pengeluaran, laba-rugi kas, pemasukan per metode/bulan, piutang & umur tunggakan (`1–30`, `31–60`, `> 60` hari), hunian, booking, dan audit staf.
- Filter periode & properti, ekspor CSV (kompatibel Excel) untuk pemasukan, pengeluaran, piutang, serta hunian & booking, dan tampilan siap cetak / simpan PDF via browser.

### Portal penghuni
- Ringkasan kontrak, tagihan belum lunas, tunggakan, dan status verifikasi.
- Daftar & detail tagihan (termasuk yang terlambat), QRIS dinamis + rekening transfer, unggah bukti pembayaran (JPG/PNG/PDF maks. 5 MB), dan riwayat pembayaran beserta alasan penolakan.

### Notifikasi & scheduler
- Email untuk tagihan baru, hasil verifikasi/penolakan pembayaran, status booking, dan undangan akun (mailer `log` di lokal, SMTP di produksi).
- Scheduler (`routes/console.php`, zona waktu `Asia/Jakarta`): kedaluwarsa hold booking tiap 5 menit, generate tagihan harian 01:00, pengingat harian 08:00, dan pemroses antrean tiap menit.

Penjelasan lengkap setiap modul ada di **[`docs/FITUR.md`](docs/FITUR.md)**, sedangkan langkah pemakaian per peran ada di **[`docs/PANDUAN_PENGGUNAAN.md`](docs/PANDUAN_PENGGUNAAN.md)**.

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 13 (`laravel/framework ^13.17`), PHP 8.3+ (dikembangkan dengan PHP 8.4) |
| Database | SQLite (lokal & test), MySQL/MariaDB (produksi) |
| Website publik | Blade, Tailwind CSS 4, Alpine.js, font Plus Jakarta Sans |
| Dashboard & portal | Inertia.js v3 (`inertiajs/inertia-laravel ^3.8`, `@inertiajs/react ^3.12`), React 19, TypeScript 7, Vite 8, Tailwind CSS 4, `lucide-react` |
| QR | `endroid/qr-code ^6.1` (render SVG), `jsqr` (membaca QRIS dari gambar di browser) |
| Auth & izin | Kustom — login/logout, undangan set password, middleware role, izin per properti |
| Antrean & email | `QUEUE_CONNECTION=database`, Laravel Notification (mailer `log` di lokal) |
| Pengujian | PHPUnit 12 (80 test, 774 assertion), Laravel Pint |

## Kebutuhan Sistem

- **PHP 8.3+** dengan ekstensi: `ctype`, `curl`, `dom`, `fileinfo`, `gd` (dengan FreeType, JPEG, PNG, WebP), `intl`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `tokenizer`, `xml`, `zip`.
- **Composer 2**.
- **Node.js 20.19+ atau 22+** (proyek dikembangkan dengan Node 26) dan npm, hanya untuk build aset di lokal.
- Tidak wajib MySQL untuk mencoba di lokal — SQLite sudah cukup. Di Windows PowerShell gunakan `npm.cmd` bila `npm.ps1` diblokir ExecutionPolicy.

## Instalasi Lokal

```bash
git clone https://github.com/herayafpm/herakos.git
cd herakos

composer install
cp .env.example .env            # PowerShell: Copy-Item .env.example .env
php artisan key:generate

# SQLite lokal: pastikan file database/database.sqlite ada
# PowerShell: New-Item database/database.sqlite -ItemType File -Force
# Linux/macOS: touch database/database.sqlite

php artisan migrate:fresh --seed
php artisan storage:link

npm install
npm run build                   # PowerShell: npm.cmd run build

php artisan serve
```

Buka <http://localhost:8000>. Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` dan `php artisan serve` di dua terminal. Saat mengubah kode PHP di produksi/lokal, format dengan `vendor/bin/pint` (`vendor\bin\pint --format agent` di PowerShell).

> **Catatan `APP_URL`:** aset foto properti & tautan memakai `APP_URL` dari `.env`. Jika menjalankan di host/port berbeda (mis. `127.0.0.1:8000`), sesuaikan `APP_URL` agar gambar tidak gagal dimuat.

## Kredensial Demo

`php artisan migrate:fresh --seed` membuat data demo: 3 properti (Kos Melati Jaya, Griya Asri Kontrakan, Kos Putri Anggrek), 12 unit, 4 penghuni, 4 kontrak, 13 tagihan, 13 pembayaran, 5 booking (semua status utama), 17 pengeluaran, 3 prospek, 2 QRIS statis, dan 3 penugasan staf.

| Peran | Email | Kata sandi | Catatan |
| --- | --- | --- | --- |
| Owner / Manager | `owner@herakos.test` | `password` | Akses penuh semua properti, staf, rekening, QRIS, audit |
| Staf — Operasional | `operasional@herakos.test` | `password` | Ditugaskan di **Kos Melati Jaya** (preset Operasional) |
| Staf — Keuangan | `keuangan@herakos.test` | `password` | Ditugaskan di **Kos Melati Jaya** & **Griya Asri Kontrakan** (preset Keuangan) |
| Penghuni | `penghuni@herakos.test` | `password` | Portal penghuni (Budi Santoso, Kos Melati Jaya) |

> **Penting:** kredensial di atas hanya untuk pengembangan/demo. Jangan menjalankan `DatabaseSeeder` di produksi dan ganti semua kata sandi demo. Panduan membuat owner pertama di server ada di [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md).

### Alur coba cepat (5 menit)

1. Masuk sebagai **owner**, buka **Dashboard** untuk melihat ringkasan dan antrean verifikasi.
2. Buka **Tagihan → INV-202701-DB0DAJ** (memiliki pembayaran QRIS menunggu verifikasi) → klik **Verifikasi**.
3. Buka **Laporan** untuk melihat perubahan pemasukan & laba-rugi kas.
4. Buka halaman publik `/properti/kos-melati-jaya`, pilih unit tersedia, isi form booking → halaman `/booking/{token}` menampilkan QRIS dinamis dengan nominal DP.
5. Masuk sebagai **penghuni** untuk melihat portal dan membayar tagihan (QRIS dinamis / transfer + unggah bukti).

## Menjalankan Aplikasi & Scheduler

Di lokal, jalankan scheduler dengan `php artisan schedule:work` (atau jalankan command satu per satu). Di produksi cukup satu Cron `php artisan schedule:run` setiap menit — lihat [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md).

| Command | Jadwal | Fungsi |
| --- | --- | --- |
| `php artisan bookings:expire` | tiap 5 menit | Hold `pending_payment` yang melewati `expires_at` → `expired` |
| `php artisan invoices:generate` | harian 01:00 | Membuat tagihan periode berikutnya (idempoten, H-7 bulanan / H-30 tahunan) |
| `php artisan reminders:send` | harian 08:00 | Pengingat tagihan H-3, H, dan lewat jatuh tempo (diulang tiap 7 hari) |
| `php artisan queue:work --stop-when-empty --tries=3` | tiap menit | Memproses antrean email/notifikasi (`QUEUE_CONNECTION=database`) |

Semua command dapat dijalankan manual kapan saja (aman & idempoten). Pengiriman email di lokal tercatat di `storage/logs/laravel.log` karena `MAIL_MAILER=log`.

## Pengujian & Kualitas Kode

```bash
php artisan test                      # 80 test, 774 assertion (SQLite in-memory)
vendor/bin/pint --format agent        # format kode PHP (Laravel Pint)
npm run build                         # build aset produksi ke public/build
```

Cakupan test: `QrisPayloadService` (CRC16, tag dinamis, validasi payload), `BookingService` (hold, anti-overbooking, DP, verifikasi/tolak, konversi, kedaluwarsa), `BillingService` (generate idempoten, lead time, akhir kontrak), `PaymentService` (submit/verify/reject/manual), kontrol akses & izin staf, `ReportService` (DP dihitung sekali, aging piutang, cakupan laporan staf), halaman publik & booking, panel manager, serta autentikasi & portal penghuni.

## Ekspor Laporan

- **CSV** — delimiter `;` dengan BOM UTF-8 agar langsung terbuka rapi di Excel berbahasa Indonesia. Tersedia untuk pemasukan, pengeluaran, piutang & umur tunggakan, serta hunian & booking.
- **Cetak / PDF** — tombol **Cetak** pada halaman laporan memakai dialog cetak browser (pilih *Save as PDF*).
- Ekspor XLSX/PDF server-side belum disertakan dan dapat ditambahkan kemudian.

## Struktur Proyek

```
app/
  Console/Commands/          bookings:expire, invoices:generate, reminders:send
  Http/Controllers/Public/   Home, Property, Booking, Inquiry (Blade)
  Http/Controllers/Auth/     Login, Invitation, Profile
  Http/Controllers/Manager/  Dashboard, Property, Unit, Tenant, Tenancy, Booking,
                             Invoice, Payment, Expense, Report, Staff, Setting, Qris
  Http/Controllers/Tenant/   Portal, Invoice
  Models/                    User, Property, Unit, Tenant, Tenancy, Booking, Invoice,
                             Payment, PropertyQris, PropertyUser, Invitation, ...
  Services/                  QrisPayloadService, QrCodeRenderer, BookingService,
                             BillingService, PaymentService, ReportService, AccessService,
                             InvitationService
  Support/                   Permissions, WhatsApp, helpers (wa_link, notify_email)
database/
  migrations/                13 migrasi domain + tabel bawaan Laravel
  factories/                 Factory seluruh model (dipakai test)
  seeders/DatabaseSeeder.php Data demo + ilustrasi dibuat via GD
resources/
  views/                     app.blade.php (root Inertia) + layouts/public + public/* (Blade)
  js/Pages/                  Auth, Manage/*, Portal/* (Inertia React)
  js/Components/, js/Layouts.tsx, js/app.tsx, js/public.js
  css/app.css                Tailwind CSS 4 + komponen `hk-*`
routes/                      web.php, auth.php, manager.php, tenant.php, console.php
tests/                       Unit + Feature (PHPUnit)
docs/
  FITUR.md                   Dokumentasi fitur & aturan bisnis
  PANDUAN_PENGGUNAAN.md      Panduan pemakaian per peran
  DEPLOY_CPANEL.md           Panduan deploy shared hosting cPanel
  RENCANA.md                 Rencana, status, dan catatan sesi pengembangan
  screenshots/               Tangkapan layar aplikasi (data demo)
public/
  images/logo/               Logo Herakos (mark, lockup, OG image)
  build/                     Aset produksi hasil `npm run build`
```

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [`docs/FITUR.md`](docs/FITUR.md) | Detail fitur, alur status, aturan bisnis, matriks izin, keamanan, dan batasan |
| [`docs/PANDUAN_PENGGUNAAN.md`](docs/PANDUAN_PENGGUNAAN.md) | Panduan langkah demi langkah untuk owner, staf, penghuni, dan pengunjung |
| [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md) | Deploy shared hosting cPanel: PHP, MySQL, Cron, queue, storage, backup |
| [`docs/RENCANA.md`](docs/RENCANA.md) | Rencana proyek, skema database, catatan implementasi & riwayat sesi |
| [`docs/screenshots/`](docs/screenshots) | Tangkapan layar seluruh halaman utama |

## Deployment

Panduan lengkap untuk **shared hosting cPanel** (PHP 8.3+, MySQL, Cron, tanpa Node di server) ada di [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md). Ringkasnya:

1. Build aset di lokal: `npm run build` → folder `public/build` (sudah tersedia di repo).
2. Unggah proyek tanpa `node_modules`, lalu arahkan document root domain/subdomain ke folder `public/`.
3. Isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, kredensial MySQL, SMTP, `APP_URL`), jalankan `composer install --no-dev --optimize-autoloader`.
4. `php artisan key:generate --force`, `php artisan migrate --force`, `php artisan storage:link`, lalu `php artisan config:cache route:cache view:cache`.
5. Tambahkan satu Cron tiap menit: `php artisan schedule:run`.
6. Buat akun owner pertama (jangan jalankan `DatabaseSeeder` di produksi).

## Kontribusi

Kontribusi terbuka untuk perbaikan bug, dokumentasi, test, maupun fitur baru:

1. Fork repo dan buat branch baru (`feat/nama-fitur` atau `fix/nama-bug`).
2. Ikuti gaya kode yang ada: PHP mengikuti Laravel Pint (`vendor/bin/pint --format agent`), TypeScript mengikuti konvensi di `resources/js`.
3. Tambahkan/perbarui test untuk perubahan logika bisnis, lalu pastikan `php artisan test` hijau.
4. Jika mengubah frontend, jalankan `npm run build` dan sertakan hasil `public/build` bila relevan.
5. Buka Pull Request dengan penjelasan perubahan, langkah uji, dan tangkapan layar bila ada perubahan UI.

Jangan mengubah dependensi utama, skema pembayaran manual, atau aturan keamanan tanpa diskusi terlebih dahulu lewat Issue.

## Keamanan

- Payload QRIS statis disimpan **terenkripsi** menggunakan `APP_KEY`. Jangan pernah mengganti `APP_KEY` setelah ada QRIS tersimpan tanpa rencana input ulang.
- Bukti pembayaran & kuitansi pengeluaran disimpan di disk privat (`storage/app/private`) dan hanya diakses lewat route terautentikasi dengan cek izin.
- Jangan menaruh `.env`, `storage/logs`, atau backup database di dalam `public_html`.
- Aktifkan HTTPS, `APP_DEBUG=false`, dan `APP_ENV=production` di produksi. Login dibatasi 10 percobaan/menit; form publik juga memiliki rate limit.
- Konfirmasi pembayaran QRIS selalu manual; verifikasi ulang nominal pada mutasi rekening/riwayat transaksi sebelum menekan **Verifikasi**.
- Menemukan celah keamanan? Laporkan secara privat ke pemilik repo (jangan buka Issue publik berisi detail eksploitasi).

## Lisensi

Herakos dirilis di bawah lisensi [MIT](LICENSE) © 2026 [herayafpm](https://github.com/herayafpm).
