# Herakos — Rencana, Status, dan Panduan Lanjutan

> Dokumen ini adalah sumber utama untuk melanjutkan pekerjaan di sesi berikutnya.
> Terakhir diperbarui: 2026-12-30 (implementasi, rebranding Herakos + logo, dokumentasi open source + screenshot, dan perbaikan layout Inertia v3 selesai).

## 1. Ringkasan Proyek

**Herakos** adalah aplikasi manajemen kos & kontrakan multi-properti dengan website publik.

| Aspek | Keputusan |
|---|---|
| Properti | Kos & kontrakan, multi-properti |
| Pengguna | Manager/Owner, Staf (per properti), Penghuni, Pengunjung publik |
| Pembayaran | Transfer manual + verifikasi; QRIS dinamis dari QRIS statis (konfirmasi tetap manual) |
| Booking | Booking online: hold slot sementara + DP via QRIS/transfer + verifikasi staf |
| WhatsApp | Hanya tautan `wa.me` (tanpa API/gateway) |
| Laporan | Pemasukan, piutang, hunian, booking, pengeluaran, laba-rugi kas, audit staf |
| Hosting | Shared hosting cPanel (tanpa SSR Node permanen) |
| Nama proyek | `C:\kerja\kosmanager` (brand default: Herakos, dapat diubah di Pengaturan) |

## 2. Stack Teknologi

- **Backend:** Laravel 13 (`laravel/framework ^13.17`), PHP 8.3+ (lokal dipakai PHP 8.4.29 NTS).
- **Database:** SQLite untuk pengembangan/testing lokal; target produksi MySQL/MariaDB.
- **Website publik:** Blade + Tailwind CSS 4 + Alpine.js (SEO-friendly, dirender server).
- **Dashboard & portal:** Inertia.js (`inertiajs/inertia-laravel ^3.8`, `@inertiajs/react ^3.12`) + React 19 + TypeScript + Vite 8 + Tailwind CSS 4 + Lucide icons.
- **QR & PDF:** `endroid/qr-code ^6.1` untuk render QR; `jsqr` di browser untuk membaca gambar QRIS statis yang diunggah owner; `dompdf/dompdf ^3.1` untuk ekspor laporan PDF server-side (XLSX dibuat native dengan `ZipArchive`).
- **Auth:** Kustom (login/logout + undangan set password + reset kata sandi mandiri via tautan email), tanpa starter kit Breeze/Jetstream.
- **Pengujian & CI:** PHPUnit 12, Playwright (`@playwright/test`) untuk E2E, TypeScript `tsc --noEmit`, Laravel Pint, GitHub Actions (`.github/workflows/ci.yml`).
- **Toolchain saat pengembangan:** PHP 8.4.29 NTS (WinGet) dengan ekstensi curl, exif, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, pdo_sqlite, sqlite3, zip; Composer 2.11.4; Node v26.15.1 & npm 12.2.3 (gunakan `npm.cmd` di PowerShell bila `npm.ps1` diblokir ExecutionPolicy).
  - **Catatan sesi (Windows):** proses shell yang sudah berjalan mungkin belum memuat PATH baru. Awali perintah dengan:
    ```powershell
    $env:Path = [Environment]::GetEnvironmentVariable('Path','User') + ';' + [Environment]::GetEnvironmentVariable('Path','Machine')
    ```

## 3. Aturan Bisnis & Alur Utama

### 3.1 Peran & Izin
- **Manager/Owner** (`users.role = manager`): akses penuh semua properti. Satu-satunya yang boleh:
  - mengelola staf & penugasan properti,
  - mengubah rekening bank & QRIS,
  - membuat/menghapus properti (edit properti dapat didelegasikan),
  - melihat laporan audit staf.
- **Staf** (`users.role = staff`): akses hanya ke properti yang ditugaskan di pivot `property_user` (status `active`), dengan preset + izin granular.
- **Penghuni** (`users.role = tenant`): terhubung ke `tenants.user_id`; hanya melihat kontrak, tagihan, pembayaran, dan profilnya sendiri.

Preset izin (dapat ditimpa toggle granular per properti):
- **Admin Properti** (`property_admin`): semua izin operasional & keuangan properti.
- **Operasional** (`operations`): properti (edit), unit, penghuni, kontrak, booking (lihat/kelola), prospek, laporan dasar. Tidak bisa verifikasi pembayaran/pengeluaran.
- **Keuangan** (`finance`): booking (lihat & verifikasi DP), tagihan, verifikasi pembayaran, pencatatan pembayaran manual, pengeluaran, laporan keuangan.

Daftar izin granular:
`properties.update`, `units.manage`, `tenants.manage`, `tenancies.manage`, `bookings.view`, `bookings.manage`, `bookings.verify`, `inquiries.manage`, `invoices.manage`, `payments.verify`, `payments.record`, `expenses.manage`, `reports.view`, `reports.finance`.

Catatan implementasi akses (sudah diuji di `tests/Feature/AccessControlTest.php`):
- Route khusus owner (`/manage/staf*`, `/manage/pengaturan*`, `/manage/qris*`) memakai middleware `role:manager`. Staf yang membuka URL tersebut via browser diarahkan ke `/manage` (dashboard); permintaan JSON mendapat **403**. Pembuatan properti (`POST /manage/properti`) juga owner-only; penghapusan properti owner-only; edit properti dapat didelegasikan lewat `properties.update`.
- Staf **Operasional** tidak punya izin pembayaran/pengeluaran, tetapi dapat **melihat** daftar & bukti pembayaran properti yang ditugaskan secara read-only karena memiliki `bookings.view` (tombol verifikasi tetap 403 di backend). Staf **Keuangan** tidak dapat membuka daftar unit (`units.manage` tidak dimiliki).
- Hak akses properti divalidasi **sebelum** validasi field pada aksi tulis (`store`/`update`) agar pengguna tanpa izin selalu mendapat 403, bukan pesan validasi.
- `EnsureRole`: user nonaktif → 403; role salah → JSON 403, browser diarahkan ke dashboard sesuai peran (`/manage` atau `/portal`). `redirectUsersTo` di `bootstrap/app.php` membuat user yang sudah login dan membuka `/masuk` langsung diarahkan ke dashboard yang benar.

### 3.2 QRIS Nominal Dinamis (Manual Confirmation)
- Owner menyimpan **QRIS statis per properti** (payload EMVCo TLV) lewat upload gambar (decode `jsqr` di browser) atau tempel payload. Server memvalidasi struktur + CRC sebelum menyimpan (terenkripsi via cast `encrypted`).
- Generate QR dinamis:
  - parse TLV root, validasi tag wajib (`00`, `52`, `53=360`, `58`, `59`, `60`, `63`) dan CRC16-CCITT-FALSE,
  - set/insert tag `01 = 12` (dinamis),
  - hapus tag tip/fee `55–57`,
  - set/replace tag `54` = nominal rupiah bulat (integer string),
  - urutkan tag root, hitung ulang CRC tag `63` (4 hex uppercase).
- Nominal QRIS tagihan = **sisa tagihan**; nominal QRIS booking = **DP**.
- Konfirmasi selalu manual: pembayar menekan "Saya sudah bayar" + upload bukti → `payments.status = pending` → staf verifikasi/tolak. Tidak ada settlement otomatis/API QRIS.
- Batasan: kompatibilitas modifikasi payload tergantung penerbit/dompet; wajib tes scan nyata. QRIS harus milik merchant sendiri. Fallback: transfer bank manual.
- Tag `01` static yang tidak ada tetap ditambahkan (`0112`).

### 3.3 Booking Online
- Pengunjung publik (tanpa akun) memilih unit, tanggal mulai, durasi dalam siklus sewa unit (bulanan/tahunan, tanpa prorata).
- Total sewa = harga per siklus × durasi. DP = nominal tetap atau persentase dari harga sewa periode pertama, dibatasi maksimal sebesar sewa periode pertama.
- Hold slot (`pending_payment`) sampai `expires_at` (default 60 menit, atur per properti). Setelah "Saya sudah bayar" (upload bukti) → `waiting_verification`; hold tetap berlaku sampai staf memutuskan.
- Scheduler `bookings:expire` mengubah `pending_payment` yang lewat waktu menjadi `expired`.
- Verifikasi DP oleh staf berizin (`bookings.verify` atau `payments.verify`):
  - setujui → `confirmed`,
  - tolak dengan alasan → `rejected`, slot dilepas.
- Konversi booking (`check-in`) hanya saat `start_date <= hari ini`, status `confirmed`:
  - membuat/menautkan tenant berdasarkan email,
  - membuat kontrak (`tenancies`, `booking_id` unik),
  - membuat tagihan pertama (sewa 1 periode) dan mengalokasikan pembayaran DP terverifikasi ke tagihan tsb (`payments.invoice_id` diisi),
  - status booking → `converted`; tagihan periode berikutnya dibuat scheduler.
- Anti-overbooking: cek bentrok dengan kontrak aktif dan booking berstatus `pending_payment` (belum expired), `waiting_verification`, `confirmed` dalam transaksi + `lockForUpdate` pada unit. Kontrak aktif tanpa `end_date` memblokir semua tanggal mulai ≥ `start_date`.
- Status booking: `pending_payment`, `waiting_verification`, `confirmed`, `rejected`, `expired`, `cancelled`, `converted`.

### 3.4 Kontrak, Tagihan, Pembayaran
- Unit memiliki `status` operasional: `active`, `maintenance`, `inactive`. Hunian/ketersediaan dihitung dari kontrak & booking.
- Satu unit tidak boleh punya dua kontrak aktif yang tumpang tindih.
- Kontrak: `active`, `ended`, `cancelled`. Saat diakhiri, `end_date` = hari ini, `ended_at` diisi, tagihan belum bayar dengan periode mulai setelah hari ini dibatalkan.
- Tagihan (`invoices`) bulanan/tahunan:
  - nomor unik, periode `period_start` s.d. `period_end` (inklusif), jatuh tempo = `period_start`,
  - dibuat otomatis oleh `BillingService` (scheduler harian) dengan jendela H-7 untuk bulanan dan H-30 untuk tahunan, idempoten (unique `tenancy_id + period_start`),
  - status: `unpaid`, `partial`, `paid`, `cancelled`; terlambat = `due_date < today` dan status `unpaid`/`partial`.
- Pembayaran (`payments`): `pending`, `verified`, `rejected`; metode `qris`, `transfer`, `cash`.
  - Tagihan: `paid_amount` = total pembayaran `verified` yang terhubung ke invoice.
  - Tenant hanya bisa upload bukti pelunasan sisa tagihan; tidak boleh ada lebih dari satu pembayaran `pending` per invoice/booking.
  - Staf dengan `payments.record` dapat mencatat pembayaran manual langsung `verified`.
  - Verifikasi/pending booking DP disatukan di `PaymentService` (jika pembayaran terkait booking `waiting_verification`, status booking ikut berubah).
- Status unit & hunian: unit terisi jika ada kontrak `active` dengan `start_date <= today` dan (`end_date` null atau `>= today`).

### 3.5 Pengeluaran & Laporan
- Pengeluaran per properti: `expense_categories` (dapat ditambah staf berizin) + `expenses` (tanggal, kategori, nominal, deskripsi, bukti opsional privat, dicatat oleh).
- Laporan berbasis kas:
  - pemasukan = pembayaran `verified` (DP dihitung sekali saat diterima; saat dialokasikan ke invoice tidak dihitung lagi),
  - pengeluaran = `expenses` pada rentang tanggal,
  - laba-rugi kas = pemasukan − pengeluaran.
- Laporan: ringkasan keuangan, pemasukan per metode/properti/bulan, pengeluaran per kategori, piutang & umur tunggakan (0–30, 31–60, >60), hunian, booking, audit staf (owner).
- Filter properti dibatasi properti yang dapat diakses; `reports.finance` diperlukan untuk angka keuangan/laba-rugi; `reports.view` untuk hunian/booking/ringkasan non-finansial.

### 3.6 WhatsApp (`wa.me`)
- Helper `wa_link(?string $phone, ?string $text): ?string` menormalkan `08xx`/`8xx`/`62xx` → `62xx`, format `https://wa.me/62...?text=...`.
- Dipakai di: tombol properti publik, tombol hubungi staf/admin, tautan ke penghuni/tamu di dashboard. Tidak ada pengiriman otomatis.

### 3.7 Notifikasi
- Email via Laravel Notification/Mail (mailer `log` di lokal; SMTP cPanel di produksi): tagihan baru, pembayaran diverifikasi/ditolak, booking dibuat/dikonfirmasi/ditolak/kedaluwarsa, undangan akun.
- Pengingat jatuh tempo (H-3, H, lewat jatuh tempo) dan expire booking dijadwalkan via scheduler/Cron.

## 4. Skema Database

Migrasi utama (lihat `database/migrations`):
- `users` (+ `role`, `phone`, `is_active`), `tenants`, `invitations`.
- `properties`, `property_photos`, `facilities`, `facility_property`, `facility_unit`.
- `units`.
- `property_user` (penugasan staf: `preset`, `permissions` JSON, `status`).
- `property_qris` (payload terenkripsi, merchant_name, merchant_city, nmid, is_active, verified_at, updated_by).
- `bank_accounts`.
- `bookings`, `tenancies`, `invoices`, `payments`.
- `expense_categories`, `expenses`.
- `inquiries`.
- `settings` (key/value).
- `activity_logs`.
- Tabel bawaan Laravel: cache, jobs, sessions, password_reset_tokens, notifications (jika ditambah).

Status:
- `units.status`: active | maintenance | inactive
- `tenancies.status`: active | ended | cancelled
- `bookings.status`: pending_payment | waiting_verification | confirmed | rejected | expired | cancelled | converted
- `invoices.status`: unpaid | partial | paid | cancelled (overdue = derived)
- `payments.status`: pending | verified | rejected
- `payments.method`: qris | transfer | cash
- `inquiries.status`: new | contacted | closed

## 5. Struktur Kode (Aktual)

```
app/
  Console/Commands/                  ExpireBookings, GenerateInvoices, SendDueReminders
  Http/Controllers/Public/           Home, Property, Booking, Inquiry (Blade)
  Http/Controllers/Auth/             Login, Invitation, Profile
  Http/Controllers/Manager/          Dashboard, Property, Unit, Tenant, Tenancy, Booking,
                                     Invoice, Payment, Expense, Report, Staff, Setting, Qris
  Http/Controllers/Tenant/           Portal, Invoice
  Http/Middleware/                   EnsureRole, HandleInertiaRequests
  Models/                            18 model (User, Property, Unit, Tenant, Tenancy, Booking,
                                     Invoice, Payment, PropertyQris, PropertyUser, Invitation, ...)
  Notifications/AppMailNotification.php
  Services/                          QrisPayloadService, QrCodeRenderer, BookingService,
                                     BillingService, PaymentService, ReportService,
                                     AccessService, InvitationService
  Support/                           Permissions, WhatsApp, helpers.php (wa_link, notify_email)
database/
  migrations/                        3 migrasi bawaan Laravel + 13 migrasi domain
  factories/                         Semua factory model
  seeders/DatabaseSeeder.php         Data demo + ilustrasi GD
resources/
  views/app.blade.php                Root Inertia + meta CSRF
  views/layouts/public.blade.php     Layout Blade publik (SEO, Alpine, Tailwind)
  views/public/                      home, properties/index, properties/show, bookings/show
  js/app.tsx                         Entry Inertia React + pemilihan layout
  js/public.js                       Entry Alpine publik
  js/Pages/Auth, Manage, Portal     21 halaman Manager/Auth + 4 halaman Portal
  js/Components/, js/Layouts.tsx     Komponen UI & layout React reusable
  js/lib/                            helper fetch/format
routes/                              web.php, auth.php, manager.php, tenant.php, console.php
tests/Unit/QrisPayloadServiceTest.php
tests/Feature/                       BookingService, BillingService, PaymentService,
                                     ReportService, AccessControl, PublicSite,
                                     ManagerPanel, AuthAndPortal
docs/FITUR.md                        dokumentasi fitur, aturan bisnis & matriks izin
docs/PANDUAN_PENGGUNAAN.md           panduan pemakaian per peran (owner/staf/penghuni/pengunjung)
docs/DEPLOY_CPANEL.md                panduan deploy cPanel/Cron/MySQL
docs/RENCANA.md                      dokumen ini
docs/screenshots/                    tangkapan layar aplikasi (data demo)
README.md                            ringkasan proyek, screenshot, kredensial demo, cara menjalankan
CONTRIBUTING.md                      panduan kontribusi open source
```

Catatan: tidak ada direktori `Policies/` terpisah — otorisasi per properti ada di `User::permissionsFor/hasPermissionOn` + `AccessService::authorize`; audit log dicatat lewat `AccessService::logActivity` (tidak ada `AuditLogger` terpisah).

## 6. Status Pekerjaan

Legenda: [x] selesai, [~] sebagian, [ ] belum.

### Fase 0 — Toolchain & Fondasi
- [x] Install PHP 8.4 NTS + ekstensi, Composer, konfigurasi PATH.
- [x] Buat proyek Laravel 13 di `C:\kerja\kosmanager` + SQLite.
- [x] Install Inertia Laravel v3, React adapter, React, TypeScript, lucide-react, jsqr, alpinejs, endroid/qr-code, laravel/boost.
- [x] Dokumen rencana & status (`docs/RENCANA.md`).
- [x] Migrasi database lengkap (13 migrasi domain + bawaan; sudah diuji `migrate:fresh --seed`).
- [x] Model, relasi, casts, scopes (+ factory untuk semua model).
- [x] Seeder & akun demo (3 properti, 12 unit, 4 tenant, 4 kontrak, 13 tagihan, 13 pembayaran, 5 booking, 17 pengeluaran, 3 inquiry, 2 QRIS, 3 penugasan staf, 4 rekening, 6 setting, 5 audit log).

### Fase 1 — Autentikasi & Akses
- [x] Login/logout, cek `is_active` (throttle 10/menit, redirect sesuai peran).
- [x] Undangan staf/penghuni (set password, token kedaluwarsa).
- [x] Middleware role, AccessService/policy per properti, audit logger (`AccessService::logActivity`).
- [x] Profil & ubah password.

### Fase 2 — Website Publik (Blade)
- [x] Layout publik (nav, footer, WhatsApp).
- [x] Beranda + pencarian + properti unggulan.
- [x] Daftar properti + filter.
- [x] Detail properti + galeri + fasilitas + unit + form booking + form minat.
- [x] Halaman status/pembayaran booking (QRIS dinamis + transfer + upload bukti + countdown).
- [x] SEO meta/OG/sitemap/robots.

### Fase 3 — Dashboard Manager/Staf (Inertia React)
- [x] Layout aplikasi + navigasi berbasis izin.
- [x] Dashboard ringkasan.
- [x] Properti (CRUD, foto, fasilitas, publikasi, setting booking/DP).
- [x] Unit (CRUD, fasilitas).
- [x] Penghuni (CRUD, undangan portal).
- [x] Kontrak (buat, detail, akhiri).
- [x] Booking (daftar, detail, verifikasi/tolak, konversi).
- [x] Tagihan (daftar, detail, generate, batalkan, catat pembayaran manual).
- [x] Pembayaran (antrean verifikasi, lihat bukti privat, setujui/tolak).
- [x] Pengeluaran & kategori.
- [x] Laporan + filter + ekspor CSV/cetak + audit staf.
- [x] Staf & penugasan properti (preset + granular).
- [x] Pengaturan situs + rekening bank (owner).
- [x] QRIS owner: simpan/tes/preview.

### Fase 4 — Portal Penghuni
- [x] Dashboard, daftar & detail tagihan, QRIS dinamis + transfer, upload bukti, riwayat, profil.

### Fase 5 — Layanan & Scheduler
- [x] `QrisPayloadService` + unit test (`tests/Unit/QrisPayloadServiceTest.php`).
- [x] `QrCodeRenderer`.
- [x] `BookingService`, `BillingService`, `PaymentService`, `ReportService`.
- [x] Command `bookings:expire`, `invoices:generate`, `reminders:send` + schedule (+ `queue:work` di scheduler).
- [x] Email notifikasi (`AppMailNotification` + helper `notify_email`).

### Fase 6 — QA & Deployment
- [x] Feature test alur kritis: **93 test, 1013 assertion, semua lulus** (`php artisan test`, SQLite in-memory).
- [x] Seeder demo + data contoh (idempoten, ilustrasi dibuat via GD).
- [x] `npm run build` sukses + smoke test server lokal via HTTP (halaman publik, login 3 peran, 15 halaman owner, aset build, preview QRIS, portal) + uji manual command scheduler.
- [x] Panduan deploy cPanel (Cron, `.env`, storage link, queue) → `docs/DEPLOY_CPANEL.md` + `README.md`.
- [x] Perbarui dokumen ini dengan status akhir & langkah berikutnya.
- [x] `vendor/bin/pint --format agent` dijalankan (kode PHP terformat).

## 7. Cara Menjalankan (Lokal)

```powershell
$env:Path = [Environment]::GetEnvironmentVariable('Path','User') + ';' + [Environment]::GetEnvironmentVariable('Path','Machine')
cd C:\kerja\kosmanager
php artisan serve
# terminal lain:
npm.cmd run dev
```

Atau build aset produksi lalu `php artisan serve`:
```powershell
npm.cmd run build
php artisan serve
```

Reset data demo (kapan saja):
```powershell
php artisan migrate:fresh --seed --force
```

Scheduler lokal:
```powershell
php artisan schedule:work      # atau jalankan command manual satu per satu:
php artisan bookings:expire
php artisan invoices:generate
php artisan reminders:send
```

Tes & format kode:
```powershell
php artisan test                  # 93 test, 1013 assertion
vendor\bin\pint --format agent
npm.cmd run build
```

### Kredensial Demo (dari `DatabaseSeeder`)

| Peran | Email | Kata sandi | Penugasan |
|---|---|---|---|
| Owner / Manager — Rina Wijaya | `owner@herakos.test` | `password` | Semua properti + fitur owner |
| Staf Operasional — Dimas Prasetyo | `operasional@herakos.test` | `password` | Kos Melati Jaya (preset `operations`) |
| Staf Keuangan — Sari Wulandari | `keuangan@herakos.test` | `password` | Kos Melati Jaya & Griya Asri Kontrakan (preset `finance`) |
| Penghuni — Budi Santoso | `penghuni@herakos.test` | `password` | Portal penghuni, Kos Melati Jaya |

Data demo: 3 properti (`kos-melati-jaya`, `griya-asri-kontrakan`, `kos-putri-anggrek`; semuanya published + booking enabled), 12 unit, 4 tenant, 4 kontrak aktif, 13 invoice (lunas/sebagian/terlambat/ada pending payment), 13 payment, 5 booking (1 converted, 1 confirmed, 1 waiting_verification, 1 pending_payment, 1 expired), 17 expense, 3 inquiry, 2 QRIS statis, 3 penugasan staf, 4 rekening, 6 setting, dan ilustrasi demo di disk `public` (`properties/demo-*.jpg`) serta bukti demo di disk `local` (`payment-proofs/demo-*.jpg`). `storage:link` sudah dibuat.

## 8. Catatan untuk Sesi Berikutnya

1. **Baca dokumen ini terlebih dahulu**; seluruh checklist Fase 0–6 sudah selesai dan `php artisan test` hijau (93 test / 1013 assertion) + 6 skenario E2E Playwright. Repo git `main` ada di GitHub: `https://github.com/herayafpm/herakos` — sudah **publik** dengan rilis **v1.0.0** dan CI GitHub Actions (lihat Bagian 13).
2. **Jangan mengulang instalasi toolchain**; PHP 8.4.29 NTS, Composer 2.11.4, Node v26.15.1, npm 12.2.3 sudah terpasang. Cukup refresh `$env:Path` di setiap perintah shell baru. Gunakan `npm.cmd` di PowerShell.
3. **Database lokal memakai SQLite** (`database/database.sqlite`) dalam kondisi data demo bersih hasil `migrate:fresh --seed`. Test memakai SQLite `:memory:` (lihat `phpunit.xml`).
4. **Jangan menjalankan `DatabaseSeeder` di produksi** — seeder membuat data & kredensial demo. Panduan membuat owner pertama tanpa data demo ada di `docs/DEPLOY_CPANEL.md` (via `php artisan tinker`).
5. **Aturan penting yang tidak boleh berubah tanpa persetujuan user:**
   - Konfirmasi pembayaran QRIS/transfer selalu manual (tidak ada auto-settlement).
   - QRIS dinamis dibuat dengan memodifikasi payload QRIS statis + CRC; jangan mengekspos payload statis ke non-owner/log.
   - Rekening & QRIS hanya owner; staf tidak boleh mengubahnya.
   - WhatsApp hanya `wa.me`.
   - Website publik tetap Blade; dashboard/portal Inertia React; tanpa SSR.
   - Booking online memakai hold + DP yang mengurangi sewa pertama; verifikasi manual; konversi ke kontrak saat check-in.
   - Laporan berbasis kas; DP dihitung sekali.
6. **Target produksi:** shared hosting cPanel (PHP 8.3+, MySQL, Cron). Aset dibangun lokal (`npm run build`), server tidak butuh Node permanen. Satu Cron `php artisan schedule:run` tiap menit menjalankan seluruh jadwal di `routes/console.php`; detail di `docs/DEPLOY_CPANEL.md`.
7. **Batasan yang diketahui / belum tercakup:** integrasi payment gateway/QRIS API resmi, WhatsApp API, multi-currency, akuntansi akrual, SSR, ekspor XLSX/PDF server-side (baru CSV + cetak), dan uji scan QRIS pada dompet nyata (wajib dilakukan manual sebelum go-live QRIS).
8. **Kredensial & dokumen:** lihat tabel di atas, `README.md`, dan `docs/DEPLOY_CPANEL.md`. Ringkasan operasional singkat: `php artisan test`, `vendor\bin\pint --format agent`, `npm.cmd run build`.

### Langkah Lanjutan Opsional (bila diminta user)

- Siapkan pipeline deploy (GitHub Actions / deploy hook cPanel) atau ubah visibilitas repo GitHub.
- Uji nyata QRIS dinamis di aplikasi dompet/bank (scan preview dari `/manage/qris`) dan uji MySQL di staging.
- Tambah ekspor XLSX/PDF server-side, laporan arus kas per metode, atau pengingat WhatsApp `wa.me` (tautan manual, bukan API).
- Uji browser E2E otomatis (Playwright/Dusk) dan audit aksesibilitas.
- Ganti brand "Herakos" dan konten demo dengan data klien sebenarnya (nama situs & WhatsApp di Pengaturan, properti, rekening, QRIS).

## 9. Keputusan Teknis Tambahan Selama Implementasi

- Login & undangan dibuat kustom agar ringan dan sesuai kebutuhan multi-peran.
- UI React memakai komponen Tailwind kustom (gaya shadcn/ui) agar dependensi lebih sedikit; ikon `lucide-react`.
- Tidak memakai package permission pihak ketiga; pengecekan izin per properti dilakukan di `User`/`AccessService` + middleware role.
- Ekspor laporan: CSV (kompatibel Excel, delimiter `;`, BOM UTF-8) dan halaman siap cetak; upgrade XLSX/PDF server-side dapat ditambahkan kemudian.
- Verifikasi pembayaran invoice butuh `payments.verify`; pembayaran DP booking boleh diverifikasi dengan `bookings.verify` **atau** `payments.verify`.
- Pengingat tagihan memakai kolom `invoices.reminder_h3_at`, `reminder_due_at`, `reminder_overdue_at`; pengingat overdue diulang tiap 7 hari selama belum dibayar.
- Layout Inertia dipilih di `resources/js/app.tsx` berdasarkan `component.layout` (`manageLayout`, `portalLayout`, `authLayout`, `roleLayout`); flash `invite_url` ditampilkan lewat `FlashStack`.
- Preview QRIS owner memakai `fetch` JSON `POST /manage/qris/{property}/preview` dengan CSRF dari `<meta name="csrf-token">`; hasil JSON tidak pernah memuat payload statis. Decode gambar QRIS di browser memakai `jsqr` via canvas.
- `QrisController@update` hanya membuang karakter baris baru/tab (`\r`, `\n`, `\t`) dan mempertahankan spasi di dalam nilai TLV — nama merchant seperti "Kos Melati Jaya" mengandung spasi yang dihitung dalam panjang TLV. Sebelumnya `preg_replace('/\s+/', '', ...)` (backend) dan `payload.replace(/\s+/g, '')` (frontend) menghapus spasi sehingga payload valid ditolak; sudah diperbaiki di keduanya.
- `bootstrap/app.php` memakai `redirectUsersTo` agar user terautentikasi yang membuka `/masuk` diarahkan sesuai peran (`/manage` atau `/portal`), bukan ke `/` oleh middleware `guest`.
- Aksi tulis manager memvalidasi hak akses properti **sebelum** validasi input (Unit/Tenant/Expense store & Tenant update); `PropertyController@store` dibatasi owner-only agar konsisten dengan halaman `create`.

## 10. Verifikasi Akhir Sesi 2026-12-30

- `php artisan test` → **93 test, 1013 assertion, 93 lulus** (durasi ±10–12 detik, SQLite in-memory). File test: `tests/Unit/QrisPayloadServiceTest.php`, `tests/Feature/{BookingService,BillingService,PaymentService,AccessControl,ReportService,PublicSite,ManagerPanel,AuthAndPortal}Test.php`.
- `npm.cmd run build` → sukses (2839 modul; `app-*.js` ±703 kB / 204 kB gzip, `app-*.css` ±80 kB, `public-*.js` ±55 kB, font Plus Jakarta Sans; hanya peringatan ukuran chunk >500 kB).
- Smoke test `php artisan serve` (HTTP nyata): `/`, `/properti/kos-melati-jaya`, `/properti?type=kos&city=Semarang`, `/masuk`, `/up`, `/sitemap.xml`, `/robots.txt` → 200; login owner → `/manage` dan 15 halaman owner → 200; aset `/build/assets/app-*.js` & `.css` → 200; preview QRIS `POST /manage/qris/{id}/preview` nominal 275.000 → JSON `amount=275000`, `point_of_initiation=12`, CRC 4 karakter, gambar data URI SVG, payload statis tidak bocor; login penghuni → `/portal`, `/portal/tagihan`, `/portal/pembayaran` → 200; login staf operasional → `/manage`, `/manage/booking`, `/manage/unit` → 200, `/manage/tagihan` → 403 (sesuai izin).
- Command dijalankan pada data demo: `bookings:expire`, `invoices:generate` (membuat 2 tagihan periode berikutnya, idempoten), `reminders:send` (7 pengingat diproses via mailer `log`); setelah itu database di-reset ke data demo bersih dengan `migrate:fresh --seed --force`.
- `vendor/bin/pint --format agent` dijalankan; file yang diformat antara lain `ReportController`, `UnitController`, `Property`, `AppMailNotification`, `PaymentService`, `QrCodeRenderer`, `ReportService`, `PropertyQrisFactory`, `PublicSiteTest`, `QrisPayloadServiceTest`.

## 11. Rebranding ke Herakos, Logo, dan Repository GitHub (2026-12-30, sesi lanjutan)

- **Nama proyek & brand:** KosManager → **Herakos** (semua tampilan, judul halaman, footer, email/notifikasi via `APP_NAME`, namespace CSS `km-*` → `hk-*`, metadata `composer.json` → `herayafpm/herakos`, `package.json`/`package-lock.json` → `herakos`, `LICENSE` MIT `herayafpm`). Folder proyek lokal tetap `C:\kerja\kosmanager`; URL repo GitHub memakai nama `herakos`.
- **Kredensial demo baru** (seeder diperbarui): `owner@herakos.test`, `operasional@herakos.test`, `keuangan@herakos.test`, `penghuni@herakos.test` (kata sandi tetap `password`). `site_name` demo = `Herakos`; `footer_note` = `Semua hak dilindungi.`.
- **Logo:** monogram **H** dari atap rumah + dua pilar dalam ubin gradasi emerald/teal. Berkas di `public/images/logo/`:
  - `herakos-mark.svg` (mark vektor), `herakos-mark-512.png`
  - `herakos-logo.svg` (lockup dengan font Plus Jakarta Sans 800 ter-embed), `herakos-logo-white.svg`, `herakos-logo.png` (942×216), `herakos-logo-white.png`
  - `herakos-og.png` (Open Graph 1200×630)
  - Favicon & ikon: `public/favicon.svg`, `public/favicon.ico` (16/32/48 PNG-in-ICO), `public/apple-touch-icon.png` (180), `public/icons/icon-192.png`, `public/icons/icon-512.png`, `public/site.webmanifest`.
- **Pemakaian di UI:** header & footer publik (`layouts/public.blade.php`), sidebar manager/portal & halaman login (`resources/js/Layouts.tsx`), header faktur/tagihan (`Manage/Invoices/Show.tsx`, `Portal/Invoices/Show.tsx` menampilkan `site.name` + mark). Favicon + manifest + `theme-color` dipasang di `app.blade.php` dan layout publik. `og:image` default `images/logo/herakos-og.png` (OG properti memakai cover properti, fallback ke OG Herakos). `site_tagline` demo tetap "Kos & kontrakan nyaman, pengelolaan rapi.".
- **Test baru:** `PublicSiteTest::test_public_pages_use_herakos_branding_logo_and_open_graph_image` memverifikasi brand, mark, OG image, favicon, dan keberadaan seluruh berkas logo/ikon/manifest. Total **93 test, 1013 assertion lulus**.
- **Smoke test HTTP (`php artisan serve` port 8124):** `/` & `/properti/kos-melati-jaya` memuat mark + OG Herakos, tidak ada sisa "KosManager"/"KM"; seluruh aset logo, favicon, ikon, manifest → 200; login `owner@herakos.test` → `/manage` (200) serta halaman tagihan/properti/QRIS/profil → 200; bundle `app-CYMI65Ak.js` memuat `Herakos` & `herakos-mark.svg` (tanpa `KosManager`). *(Bundle ini kemudian diganti `app-CwCFXG5e.js` setelah perbaikan layout di Bagian 12.)*
- **Build & kualitas:** `npm.cmd run build` sukses (`app-CYMI65Ak.js` ±704 kB, `app-B-8XHCtX.css` ±83 kB); `vendor\bin\pint --format agent` bersih; `composer validate --no-check-publish` valid (lock diperbarui via `composer update --lock`).
- **Git/GitHub:** `git init -b main`, commit awal seluruh proyek (223 berkas; `.env`, `vendor/`, `node_modules/`, `database/*.sqlite`, `public/storage` tetap di-ignore; `public/build` & `database/database.sqlite` tidak ikut). Remote `origin` → `https://github.com/herayafpm/herakos` (kemudian dipublikasikan pada sesi 13). Commit di-push ke `main` memakai email noreply GitHub `49826694+herayafpm@users.noreply.github.com` (karena proteksi email privat di akun GitHub menolak email Gmail); `user.email` repo lokal diatur ke noreply tersebut.
- **Catatan server:** saat memperbarui server yang sudah berjalan, ubah `.env` produksi (`APP_NAME=Herakos`) lalu jalankan `php artisan config:cache` ulang. Bila database produksi sudah berisi data lama dengan `site_name=KosManager`, ubah lewat menu Pengaturan atau `Setting::set('site_name', 'Herakos')`.

## 12. Dokumentasi Open Source, Tangkapan Layar, dan Perbaikan Layout Inertia v3 (2026-12-30, sesi lanjutan)

- **Dokumentasi baru/diperbarui:**
  - `README.md` ditulis ulang bergaya open source: banner OG, badge, daftar isi, galeri tangkapan layar, fitur utama, teknologi, kebutuhan sistem, instalasi lokal, kredensial demo, alur coba cepat, scheduler, pengujian, ekspor laporan, struktur proyek, tautan dokumentasi, deployment, kontribusi, keamanan, lisensi.
  - `docs/FITUR.md` — dokumentasi fitur lengkap: peta peran, website publik, booking & DP, pembayaran & QRIS dinamis, properti/unit, penghuni & kontrak, tagihan & pengingat, pengeluaran, laporan & rumus, portal penghuni, matriks izin staf, pengaturan, prospek, notifikasi & scheduler, keamanan, batasan & rencana pengembangan.
  - `docs/PANDUAN_PENGGUNAAN.md` — panduan langkah demi langkah untuk owner, staf, penghuni, dan pengunjung; arti status; rutinitas operasional; FAQ & troubleshooting.
  - `CONTRIBUTING.md` — panduan kontribusi (branch, standar kode, test, hal yang perlu dijaga).
  - `docs/RENCANA.md` — bagian ini.
- **Tangkapan layar:** 23 berkas JPEG (total ±2,7 MB) di `docs/screenshots/` diambil dari data demo memakai Playwright (Chrome headless, viewport 1440×900; mobile 390×844 @2x): `01-beranda`, `02-cari-properti`, `03-detail-properti`, `03b-detail-unit`, `04-booking-dp`, `05-masuk`, `06-beranda-mobile`, `07-dashboard`, `08-properti`, `09-booking`, `10-tagihan`, `11-detail-tagihan`, `12-pembayaran`, `13-pengeluaran`, `14-laporan`, `15-qris`, `16-staf`, `17-pengaturan`, `18-portal`, `19-portal-tagihan`, `20-portal-tagihan-bayar`, `21-portal-riwayat`, `05b-lupa-sandi`. Playwright dijalankan dari instalasi sementara di luar proyek (tidak menambah dependensi proyek). Saat mengambil screenshot, server dijalankan di port 8000 dengan `APP_URL=http://127.0.0.1:8000` sementara (setelah selesai dikembalikan ke `http://localhost:8000`) agar URL foto `/storage/...` dapat dimuat.
- **Bug kritis yang ditemukan & diperbaiki — Inertia v3 layout resolver:** halaman Inertia (login, dashboard, portal) sebelumnya **blank** di browser dengan `Minified React error #31` (objek props dikirim sebagai children ke layout). Penyebab: di `@inertiajs/react` 3.12, `isLayoutResolver(value)` mensyaratkan `typeof value === 'function' && value.length <= 1 && typeof value.prototype === 'undefined'`. Wrapper layout di `resources/js/Layouts.tsx` ditulis sebagai `export function manageLayout(page) {}` (deklarasi fungsi biasa yang memiliki `.prototype`) sehingga dianggap komponen layout, bukan resolver. **Perbaikan:** ubah keempat wrapper (`manageLayout`, `portalLayout`, `authLayout`, `roleLayout`) menjadi **arrow function** (`export const manageLayout = (page: ReactNode) => ...`). Test HTTP sebelumnya tidak menangkap ini karena hanya memeriksa status/HTML, bukan render React; verifikasi kini dilakukan dengan Playwright (tanpa `pageerror`/console error/HTTP ≥ 400 di semua halaman).
- **Perbaikan tambahan dari `tsc --noEmit` (kini bersih):**
  - `tsconfig.json` ditambah `"types": ["vite/client"]` agar `import.meta.env` & `import.meta.glob` dikenali.
  - `Manage/Tenancies/Show.tsx`: duplikasi properti `tenant` di interface `Props` dihapus dan diganti tipe objek `tenant` yang sesuai respons controller.
  - `Portal/Invoices/Show.tsx` + `Tenant\InvoiceController@show`: menambahkan field `status` pada data `payments` portal. Sebelumnya frontend memakai `payment.status` untuk mendeteksi bukti yang ditolak, tetapi backend tidak mengirim field tersebut sehingga kartu "pembayaran sebelumnya ditolak" tidak pernah muncul. Ditambah test `AuthAndPortalTest::test_portal_invoice_detail_exposes_payment_status_so_rejected_proofs_can_be_resent` (assert Inertia: `invoice.payments.0.status = rejected`, `canPay = true`).
- **Verifikasi ulang:** `npm.cmd run build` sukses → `app-CwCFXG5e.js` (±703,7 kB) & `app-B-8XHCtX.css` (±82,9 kB); `php artisan test --compact` → **93 test, 1013 assertion lulus**; `vendor\bin\pint --format agent` bersih; `npx tsc --noEmit` tanpa error. Playwright membuka beranda, katalog, detail, halaman booking DP, login, 11 halaman owner, portal, tagihan & riwayat portal → semua tampil tanpa error (`NO BROWSER PROBLEMS`); QRIS pada halaman booking & portal tampil, foto `/storage/...` termuat.
- **Catatan lingkungan screenshot:** `.env` lokal sempat diubah sementara `APP_URL=http://127.0.0.1:8000` lalu dikembalikan ke `http://localhost:8000`; database lokal di-reset dengan `migrate:fresh --seed --force` sebelum pengambilan gambar.
- **Status open source (saat sesi 12):** repo GitHub saat itu masih **private**; kemudian dipublikasikan pada sesi 13.

## 13. Fitur Lanjutan, CI, E2E, dan Rilis Publik v1.0.0 (2026-12-30, sesi lanjutan)

- **Reset kata sandi mandiri:** `PasswordResetController` + halaman `Auth/ForgotPassword.tsx` & `Auth/ResetPassword.tsx`; tautan dari halaman masuk; token acak 64 karakter disimpan **hash** di `password_reset_tokens`, berlaku **60 menit**, sekali pakai, respons seragam (anti-enumerasi), hanya akun aktif, rate limit 6/menit; rotasi `remember_token` + audit log. Test: `tests/Feature/PasswordResetTest.php` (4 test). Di lokal tautan reset tercatat di `storage/logs/laravel.log` (`MAIL_MAILER=log`).
- **Pengingat WhatsApp manual:** `Invoice::whatsappReminderUrl()` (pesan berisi nama, nomor tagihan, properti/unit, sisa tagihan, status jatuh tempo) ditampilkan sebagai tombol **Ingatkan via WhatsApp** di detail tagihan & tautan di daftar tagihan; `Invoice::whatsappReminderUrl()` mengembalikan `null` untuk tagihan lunas/dibatalkan/tanpa nomor telepon. Test: `tests/Feature/InvoiceReminderTest.php` (3 test).
- **Ekspor laporan CSV / XLSX / PDF:** `ReportExportService` + `resources/views/reports/pdf.blade.php`; format `csv` (BOM UTF-8), `xlsx` (Office Open XML native via `ZipArchive`, satu sheet per bagian, judul/header tebal), `pdf` (Dompdf, A4). Bagian: `summary` (ringkasan keuangan + arus kas bulanan + pemasukan per metode & porsi + pengeluaran per kategori + umur tunggakan), `income`, `expense`, `receivables`, `occupancy`. `ReportController@export` memvalidasi whitelist section/format, fallback aman (`income`/`csv`), dan menolak staf tanpa `reports.finance` untuk bagian keuangan (403). UI laporan: baris **Ekspor laporan** dengan pilihan format + tombol per bagian; daftar "Pemasukan per metode" kini menampilkan porsi %. Dependensi baru: `dompdf/dompdf ^3.1` (composer.json/lock). Test: `tests/Feature/ReportExportTest.php` (6 test, termasuk validasi isi ZIP XLSX & header `%PDF-`).
- **Playwright E2E:** `@playwright/test ^1.66` (devDependency), `playwright.config.ts` (webServer `php artisan serve` di `127.0.0.1:8000` + `APP_URL` override; `PLAYWRIGHT_CHANNEL=chrome` untuk lokal tanpa unduh browser), `tests/e2e/herakos.spec.ts` berisi 6 skenario: website publik & foto termuat, halaman booking DP + QRIS dinamis via tautan "Halaman tamu", owner (dashboard, laporan, preview QRIS), pembatasan staf operasional (`/manage/tagihan` 403, `/manage/staf` redirect), portal penghuni (QRIS + form bukti), lupa kata sandi. Script `npm run test:e2e`; hasil lokal: **6 passed (±33 detik)**.
- **Bug UI yang ditemukan E2E:** input nominal **Preview QRIS** memakai `min={1}` + `step={1000}` sehingga nilai default `1000000` dianggap tidak valid oleh validasi HTML (pesan "nearest valid values 999001 and 100001"); diubah ke `step={1}`. Preview & E2E kini lulus.
- **Code splitting Inertia:** `resources/js/app.tsx` memakai `import.meta.glob('./Pages/**/*.tsx')` lazy + `resolve` async; build menghasilkan chunk per halaman; bundle utama turun dari ±704 kB menjadi **±381,7 kB** (`app-CI8mVeOP.js`), peringatan chunk >500 kB hilang. Test/build/E2E tetap lulus.
- **GitHub Actions CI:** `.github/workflows/ci.yml` — pada push/PR ke `main`: setup PHP 8.4 + ekstensi, composer install, siapkan `.env` & SQLite, Node 22 + `npm ci`, `npm run build`, `npx tsc --noEmit`, `php artisan test`, `vendor/bin/pint --test`, `migrate:fresh --seed`, `storage:link`, pasang Chromium Playwright, `npm run test:e2e`; unggah laporan Playwright bila gagal. Template Issue (bug/feature) & PR ditambahkan di `.github/`.
- **Dokumentasi & rilis:** `CHANGELOG.md` (v1.0.0), README diperbarui (badge CI, 93 test + 6 E2E, fitur reset/WA/ekspor, struktur, CI), `docs/FITUR.md` (bagian 14 Akun & Reset, ekspor baru, batasan/roadmap), `docs/PANDUAN_PENGGUNAAN.md` (langkah reset, ekspor, WhatsApp, FAQ), `docs/DEPLOY_CPANEL.md` (checklist go-live + troubleshooting PDF/XLSX/reset), `CONTRIBUTING.md`. Screenshot diambil ulang untuk halaman yang berubah (login, laporan, tagihan, detail tagihan, QRIS) + tambahan `05b-lupa-sandi.jpg` → total **23 berkas** di `docs/screenshots/` (±2,8 MB), Playwright screenshot tanpa error.
- **Kompatibilitas CI Linux:** percobaan CI pertama gagal pada 4 test yang memakai `assertInertia()->component(...)` karena Inertia default mencari halaman di `resources/js/pages` (huruf kecil) sedangkan proyek memakai `resources/js/Pages` (lokal Windows case-insensitive sehingga lolos). Ditambahkan `config/inertia.php` (`pages.paths = [resource_path('js/Pages')]`, `ensure_pages_exist = false`). CI kedua (run `52740625213`) **hijau seluruhnya**: build, `tsc`, PHPUnit (93 test / 1013 assertion), Pint, dan 6 E2E Playwright di Linux.
- **Privasi riwayat git:** sebelum repo dipublikasikan, riwayat git ditulis ulang (`git filter-branch`) untuk menghapus path username lokal Windows dari `docs/RENCANA.md` di seluruh commit, lalu di-force-push ke `main` (hash commit berubah; riwayat publik bersih).
- **Verifikasi akhir sesi 13:** `php artisan test --compact` → **93 test, 1013 assertion lulus** (21 detik); `npm run test:e2e` → 6 passed; `npx tsc --noEmit` → bersih; `vendor/bin/pint --format agent` → bersih; `composer validate --no-check-publish` → valid; `npm run build` → sukses (main `app-CI8mVeOP.js` 381,74 kB / 119,8 kB gzip).
- **Rilis & publikasi:** repo GitHub diubah menjadi **publik** (`https://github.com/herayafpm/herakos`), tag & rilis **v1.0.0** dibuat; badge CI aktif. **Yang tetap perlu tindakan manual pemilik:** uji scan QRIS dinamis dengan aplikasi dompet/bank nyata sebelum go-live, dan deploy ke hosting cPanel sesuai `docs/DEPLOY_CPANEL.md` (butuh kredensial hosting/domain).
- **Catatan lingkungan:** `.env` lokal `APP_URL=http://localhost:8000` dikembalikan setelah screenshot; database lokal di-reset dengan `migrate:fresh --seed --force`; `test-results/`, `playwright-report/` di-ignore.

_(Dokumen ini diperbarui di akhir sesi implementasi, rebranding, dokumentasi open source, dan rilis v1.0.0; pertahankan saat menambah fitur.)_
