# Herakos

Aplikasi manajemen **kos & kontrakan multi-properti**: website publik untuk pemasaran dan booking online, dashboard untuk pemilik dan staf per properti, serta portal penghuni untuk melihat tagihan dan membayar.

Dibangun dengan **Laravel 13** (PHP 8.3+), **Blade + Tailwind CSS + Alpine.js** untuk website publik (SEO-friendly), dan **Inertia.js + React 19 + TypeScript + Tailwind CSS** untuk dashboard manager dan portal penghuni. Tanpa SSR dan tanpa Node permanen di server — cocok untuk shared hosting cPanel.

## Logo & Identitas

Logo **Herakos** adalah monogram **H** yang terbentuk dari atap rumah dan dua pilar rumah, di dalam ubin hijau-emerald — melambangkan hunian (kos & kontrakan) yang tertata dan terkelola dengan rapi. Huruf awalnya sekaligus merujuk pada nama pendiri (Hera).

| Berkas | Kegunaan |
|---|---|
| `public/images/logo/herakos-mark.svg` / `.png` | Ikon mark untuk header, sidebar, dan login |
| `public/images/logo/herakos-logo.svg` / `.png` / `-white` | Logo lengkap (mark + wordmark) untuk materi promosi/website |
| `public/images/logo/herakos-og.png` | Gambar Open Graph 1200×630 untuk berbagi tautan media sosial |
| `public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png`, `public/icons/icon-*.png`, `public/site.webmanifest` | Favicon, ikon aplikasi & manifest web app |

## Fitur Utama

- **Website publik**: beranda, pencarian & filter properti, detail properti (galeri, fasilitas, unit, rekening bank, tombol WhatsApp `wa.me`), form minat, sitemap & robots.txt, meta/OG.
- **Booking online tanpa akun**: pilih unit, tanggal mulai, dan durasi → sistem menahan slot sementara (`hold`) dan menghitung DP → tamu membayar DP via QRIS dinamis atau transfer bank + unggah bukti → staf memverifikasi manual → DP mengurangi sewa periode pertama saat check-in/konversi ke kontrak.
- **Pembayaran**:
  - Transfer manual + bukti (disimpan privat) + verifikasi manual.
  - **QRIS nominal dinamis** per properti: payload QRIS statis milik owner divalidasi (struktur TLV + CRC16) dan disimpan terenkripsi; sistem menyisipkan tag `54` (nominal rupiah) ke payload, menandai dinamis (`01=12`), menghapus tag tip `55–57`, lalu menghitung ulang CRC. Konfirmasi pembayaran tetap manual.
  - Pencatatan pembayaran manual (tunai/transfer) oleh staf berizin `payments.record`.
- **Multi-staf per properti**: preset **Admin Properti**, **Operasional**, dan **Keuangan** dengan opsi izin granular per properti. Rekening bank, QRIS, staf, pembuatan/penghapusan properti, dan audit log hanya untuk owner. Staf hanya mengakses properti yang ditugaskan.
- **Kontrak & tagihan**: kontrak bulanan/tahunan, generator tagihan otomatis (H-7 bulanan, H-30 tahunan) yang idempoten, pengakhiran kontrak membatalkan tagihan belum dibayar untuk periode setelah hari ini.
- **Pengeluaran**: kategori + pengeluaran per properti dengan bukti opsional (privat).
- **Portal penghuni**: ringkasan, daftar & detail tagihan, pembayaran QRIS dinamis/transfer + unggah bukti, riwayat pembayaran.
- **Laporan berbasis kas**: pemasukan (DP dihitung sekali saat diterima), pengeluaran, laba-rugi kas, piutang & umur tunggakan, hunian, booking, dan audit staf (owner). Filter per properti/periode, ekspor CSV (kompatibel Excel) dan tampilan siap cetak.
- **Notifikasi & scheduler**: email tagihan baru, hasil verifikasi pembayaran, status booking, undangan akun, pengingat jatuh tempo (H-3, H, lewat jatuh tempo tiap 7 hari), dan kedaluwarsa hold booking otomatis.

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 13.50, PHP 8.4 (syarat minimum PHP 8.3) |
| Database | SQLite (lokal & test), MySQL/MariaDB (produksi) |
| Website publik | Blade, Tailwind CSS 4, Alpine.js |
| Dashboard & portal | Inertia.js v3 (`inertiajs/inertia-laravel ^3.8`, `@inertiajs/react ^3.12`), React 19, TypeScript, Vite 8, Tailwind CSS 4, lucide-react |
| QR | `endroid/qr-code ^6.1` (render SVG), `jsqr` (baca QRIS dari gambar di browser) |
| Auth & izin | Kustom (login/logout, undangan set password, middleware role, izin per properti) |
| Email | Laravel Notification (`log` di lokal, SMTP di produksi) |

## Kredensial Demo

Setelah menjalankan `php artisan migrate:fresh --seed`, tersedia data demo 3 properti, 12 unit, 4 penghuni, 13 tagihan, 13 pembayaran, 5 booking, 17 pengeluaran, dan 2 QRIS statis.

| Peran | Email | Kata sandi | Catatan |
|---|---|---|---|
| Owner / Manager | `owner@herakos.test` | `password` | Akses penuh semua properti, staf, rekening, QRIS, audit |
| Staf — Operasional | `operasional@herakos.test` | `password` | Ditugaskan di **Kos Melati Jaya** (preset Operasional) |
| Staf — Keuangan | `keuangan@herakos.test` | `password` | Ditugaskan di **Kos Melati Jaya** & **Griya Asri Kontrakan** (preset Keuangan) |
| Penghuni | `penghuni@herakos.test` | `password` | Portal penghuni (Budi Santoso, Kos Melati Jaya) |

> **Penting:** kredensial di atas hanya untuk pengembangan/demo. Ganti semua kata sandi, hapus data demo, dan jangan jalankan `DatabaseSeeder` di produksi.

## Menjalankan di Lokal

Prasyarat: PHP 8.3+ dengan ekstensi `pdo_sqlite`/`pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `intl`, `zip`, `curl`; Composer; Node.js 20.19+ (disarankan 22/24+; proyek dikembangkan dengan Node 26). Di Windows PowerShell gunakan `npm.cmd` jika `npm.ps1` diblokir ExecutionPolicy.

```powershell
cd C:\kerja\kosmanager

composer install
copy .env.example .env
php artisan key:generate
# Pastikan file database/database.sqlite ada (buat file kosong bila belum)
php artisan migrate:fresh --seed
php artisan storage:link

npm install
npm.cmd run build      # atau: npm.cmd run dev (hot reload) di terminal terpisah

php artisan serve
```

Buka `http://127.0.0.1:8000`. Untuk pengembangan frontend dengan hot reload, jalankan `npm.cmd run dev` dan `php artisan serve` di dua terminal.

Akun owner dapat membuka:
- Website publik: `/` dan `/properti`
- Login: `/masuk`
- Dashboard: `/manage` (owner & staf)
- Portal penghuni: `/portal`
- Simulasi pembayaran QRIS/transfer: halaman publik properti → booking → `/booking/{token}` atau detail tagihan di portal.

### Scheduler & Command

```powershell
php artisan schedule:work          # menjalankan scheduler di lokal
php artisan bookings:expire        # kedaluwarsakan hold booking
php artisan invoices:generate      # buat tagihan jatuh tempo/akan jatuh tempo
php artisan reminders:send         # kirim pengingat tagihan
```

Jadwal di `routes/console.php` (zona waktu `Asia/Jakarta`):

| Jadwal | Command | Fungsi |
|---|---|---|
| Tiap 5 menit | `bookings:expire` | Hold `pending_payment` yang lewat `expires_at` → `expired` |
| Harian 01:00 | `invoices:generate` | Buat tagihan periode berikutnya (idempoten) |
| Harian 08:00 | `reminders:send` | Pengingat H-3, H, dan lewat jatuh tempo (diulang tiap 7 hari) |
| Tiap menit | `queue:work --stop-when-empty --tries=3` | Proses antrean email/notifikasi |

### Pengujian & Kualitas Kode

```powershell
php artisan test                       # 79 test, 762 assertion (SQLite in-memory)
vendor\bin\pint --format agent         # format kode PHP (Laravel Pint)
npm.cmd run build                      # build aset produksi ke public/build
```

Cakupan test: `QrisPayloadService` (CRC16, tag dinamis, validasi), `BookingService` (hold, anti-overbooking, DP, verifikasi/tolak, konversi, kedaluwarsa), `BillingService` (generate idempoten, lead time, end tenancy), `PaymentService` (submit/verify/reject/manual), kontrol akses & izin staf, `ReportService` (DP dihitung sekali, aging piutang, cakupan laporan staf), halaman publik & booking, panel manager, autentikasi & portal penghuni.

## Ekspor Laporan

- **CSV** — delimiter `;` dengan BOM UTF-8 agar langsung terbuka rapi di Excel Indonesia. Tersedia untuk bagian pemasukan, pengeluaran, piutang & umur tunggakan, serta hunian & booking.
- **Cetak** — halaman laporan memiliki tombol cetak (gunakan "Save as PDF" pada dialog cetak browser).
- XLSX/PDF server-side belum disertakan dan dapat ditambahkan kemudian.

## Struktur Singkat

```
app/
  Console/Commands/          bookings:expire, invoices:generate, reminders:send
  Http/Controllers/Public/   Home, Property, Booking, Inquiry (Blade)
  Http/Controllers/Auth/     Login, Invitation, Profile
  Http/Controllers/Manager/  Dashboard, Property, Unit, Tenant, Tenancy, Booking,
                             Invoice, Payment, Expense, Report, Staff, Setting, Qris
  Http/Controllers/Tenant/   Portal, Invoice
  Models/                    Property, Unit, Tenant, Tenancy, Booking, Invoice, Payment, ...
  Services/                  QrisPayloadService, QrCodeRenderer, BookingService,
                             BillingService, PaymentService, ReportService, AccessService
  Support/                   Permissions, WhatsApp, helpers (wa_link, notify_email)
database/
  migrations/                13 migrasi domain + tabel bawaan Laravel
  factories/                 Semua factory model (dipakai test)
  seeders/DatabaseSeeder.php Data demo lengkap + ilustrasi via GD
resources/
  views/                     app.blade.php (root Inertia) + layouts/public + public/* (Blade)
  js/Pages/                  Auth, Manage/*, Portal/* (Inertia React)
  js/Components/, js/Layouts.tsx, js/app.tsx, js/public.js
routes/                      web.php, auth.php, manager.php, tenant.php, console.php
tests/                       Unit + Feature (PHPUnit)
docs/RENCANA.md              Spesifikasi, aturan bisnis, status & catatan sesi
docs/DEPLOY_CPANEL.md        Panduan deploy shared hosting cPanel
```

## Deployment

Panduan langkah demi langkah untuk shared hosting cPanel (PHP 8.3+, MySQL, Cron, tanpa Node di server) ada di [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md). Ringkasan:

1. Build aset di lokal: `npm run build` (hasil di `public/build`, sudah tersedia di folder proyek dan tidak diabaikan `.gitignore`).
2. Upload proyek (tanpa `node_modules`), arahkan document root domain/subdomain ke folder `public/`.
3. Atur `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, kredensial MySQL, SMTP, `APP_URL`), lalu `composer install --no-dev --optimize-autoloader` (atau unggah `vendor/`).
4. `php artisan key:generate`, `php artisan migrate --force`, `php artisan storage:link`, `php artisan config:cache route:cache view:cache`.
5. Tambahkan satu Cron tiap menit: `php artisan schedule:run`.
6. Ganti kata sandi akun demo / buat owner baru; jangan jalankan seeder demo di produksi.

## Catatan Keamanan

- Payload QRIS statis disimpan terenkripsi menggunakan `APP_KEY` — **jangan pernah mengganti `APP_KEY` setelah ada data terenkripsi** tanpa rencana dekripsi ulang.
- Bukti pembayaran dan kuitansi pengeluaran disimpan di disk privat (`storage/app/private`) dan hanya dapat diakses lewat route terautentikasi dengan cek izin.
- Jangan menaruh `.env`, `storage/logs`, atau backup database di dalam `public_html`.
- Aktifkan HTTPS dan `APP_DEBUG=false` di produksi.

## Dokumentasi Lain

- [`docs/RENCANA.md`](docs/RENCANA.md) — rencana, aturan bisnis, skema database, status pekerjaan, dan catatan lanjutan.
- [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md) — panduan deployment cPanel/Cron/MySQL.
