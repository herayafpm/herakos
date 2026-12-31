# Panduan Deploy Herakos ke Shared Hosting cPanel

Target: **shared hosting cPanel** dengan PHP 8.3+ (disarankan 8.4), MySQL/MariaDB, dan Cron. Server **tidak memerlukan Node.js permanen** — seluruh aset frontend (`public/build`) dibangun di komputer lokal lalu diunggah.

> Ringkas: upload proyek → arahkan document root ke `public/` → set `.env` MySQL & SMTP → `composer install --no-dev` → `key:generate` → `migrate --force` → `storage:link` → cache → satu Cron `schedule:run` per menit.

---

## 1. Persiapan di Komputer Lokal

Pastikan kode terbaru sudah ter-build dan lolos test:

```powershell
cd C:\kerja\kosmanager
php artisan test
npm.cmd run build
```

`npm run build` menghasilkan `public/build/` (manifest + JS/CSS + font). Folder ini **wajib ikut diunggah**. `node_modules/` tidak perlu diunggah.

Siapkan juga arsip proyek tanpa folder yang tidak diperlukan di server:

- Jangan unggah: `node_modules/`, `.git/`, `tests/` (opsional), `database/database.sqlite`, file log lama, `.env` lokal.
- `vendor/` boleh tidak diunggah bila hosting menyediakan Composer/Terminal; jika tidak ada, jalankan `composer install --no-dev --optimize-autoloader` di lokal lalu unggah `vendor/`.

Buat arsip ZIP (kecuali folder di atas) atau gunakan Git/Deployment di cPanel.

## 2. Kebutuhan Hosting

Di cPanel pastikan tersedia:

1. **PHP 8.3 atau 8.4** (MultiPHP Manager). Ekstensi wajib: `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `gd` (dengan JPEG/PNG/WebP), `fileinfo`, `intl`, `zip`, `curl`, `exif`, `ctype`, `tokenizer`, `xml`, `dom`, `zlib`.
   - Ekspor **PDF** memakai Dompdf (membutuhkan `dom`, `gd`, `mbstring`); ekspor **Excel (.xlsx)** memakai `ZipArchive` (membutuhkan `zip`). Pastikan semuanya aktif di MultiPHP.
   - `pdo_sqlite`/`sqlite3` hanya diperlukan bila ingin mencoba SQLite di server (produksi memakai MySQL).
   - **Web Push (VAPID)** memakai `minishlink/web-push` (butuh `curl`, `openssl`, `mbstring`; `bcmath`/`gmp` opsional untuk performa) dan koneksi **HTTPS keluar** dari server ke layanan push browser (FCM/Mozilla/Apple/WNS).
2. **MySQL Database** (MySQL Databases): buat database + user, beri `ALL PRIVILEGES`.
3. **Cron Jobs**.
4. **Terminal / SSH** (disarankan) untuk Composer dan Artisan. Jika tidak tersedia, gunakan "Run PHP" via cron sekali jalan atau minta bantuan support hosting.
5. **SSL/HTTPS** aktif (AutoSSL / Let's Encrypt).

## 3. Upload & Penempatan Folder

Struktur yang disarankan (nama user & domain sesuaikan):

```
/home/USER/
  herakos/                 ← seluruh proyek (app, bootstrap, config, database, resources, routes, storage, vendor, .env)
  domains/domainanda.com/
    public_html/              ← isi dari folder public/ (index.php, .htaccess, build/, storage symlink, robots.txt)
```

Atau lebih sederhana: unggah seluruh proyek ke `/home/USER/herakos` lalu ubah **document root** domain/subdomain ke `/home/USER/herakos/public` (di cPanel: *Domains* → kelola domain → *Document Root*; untuk addon/subdomain bisa diatur saat membuatnya).

Jika hosting tidak mengizinkan mengubah document root, alternatifnya:

1. Unggah seluruh proyek ke `/home/USER/herakos` (di atas `public_html`).
2. Salin isi `public/` ke `public_html/`: `index.php`, `.htaccess`, folder `build/`, hasil `storage:link` (lihat bagian 6), dan `robots.txt` bila ada.
3. Edit `public_html/index.php`:
   - `require __DIR__.'/../vendor/autoload.php';` → sesuaikan path ke `/home/USER/herakos/vendor/autoload.php`
   - `$app = require_once __DIR__.'/../bootstrap/app.php';` → sesuaikan ke `/home/USER/herakos/bootstrap/app.php`
4. Di `public_html/index.php` juga pastikan tidak ada baris `public` tambahan yang salah.

> Jangan pernah menaruh `.env`, `storage/`, `database/`, atau `vendor/` di dalam `public_html` jika document root tidak diarahkan ke `public/`.

## 4. Konfigurasi `.env` Produksi

Salin `.env.example` menjadi `.env` di root proyek, lalu sesuaikan:

```dotenv
APP_NAME=Herakos
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://domainanda.com

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cpaneluser_herakos
DB_USERNAME=cpaneluser_kosdb
DB_PASSWORD=password_database_anda

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true   # aktifkan bila HTTPS sudah berjalan
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=mail.domainanda.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@domainanda.com
MAIL_PASSWORD=password_email
MAIL_SCHEME=smtps
MAIL_FROM_ADDRESS=no-reply@domainanda.com
MAIL_FROM_NAME="${APP_NAME}"

# Web Push / notifikasi PWA (buat sekali dengan: php artisan webpush:vapid --write)
# Biarkan kosong bila belum ingin memakai Web Push; notifikasi browser tetap berjalan saat aplikasi terbuka.
VAPID_SUBJECT=mailto:admin@domainanda.com
VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=
```

Catatan:

- `SESSION_SECURE_COOKIE=true` hanya setelah HTTPS aktif; jika login gagal sebelum SSL aktif, set `false`.
- `LOG_STACK=daily` mencegah `laravel.log` membengkak.
- Untuk hosting yang tidak mendukung `QUEUE_CONNECTION=database` dengan baik, `QUEUE_CONNECTION=sync` dapat dipakai (email dikirim langsung saat request; lebih lambat tapi tanpa antrean).
- Cek alamat SMTP & port dari halaman *Email Accounts → Connect Devices* di cPanel.

## 5. Instalasi Awal (via Terminal cPanel / SSH)

```bash
cd ~/herakos

# 1) Dependensi PHP (lewati jika vendor sudah diunggah)
composer install --no-dev --optimize-autoloader

# 2) APP_KEY (wajib sebelum menyimpan QRIS terenkripsi)
php artisan key:generate --force

# 3) Permission tulis
chmod -R u+rwX storage bootstrap/cache

# 4) Migrasi database (belum ada data demo)
php artisan migrate --force

# 5) Symlink storage publik untuk foto properti
php artisan storage:link

# 5b) Kunci Web Push (VAPID) untuk notifikasi saat PWA tertutup — cukup sekali, jangan diulang saat update
php artisan webpush:vapid --write

# 6) Cache konfigurasi, route, dan view
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jika `php` di Terminal memanggil versi yang salah, pilih versi lewat MultiPHP Manager atau panggil binary-nya langsung, misalnya `/usr/local/bin/php8.4` atau `/opt/alt/php84/usr/bin/php` (cek dengan `which php` / `php -v`).

### Membuat Akun Owner Pertama & Admin Platform (tanpa data demo)

**Jangan** menjalankan `php artisan db:seed` di produksi karena `DatabaseSeeder` membuat data contoh (properti, tagihan, artikel, dan kredensial demo `@herakos.test`).

**Cara disarankan (SaaS):** buka `https://domainanda.com/daftar`, daftarkan bisnis pertama Anda (uji coba 14 hari), lalu aktifkan paket lewat halaman admin platform.

Buat akun **admin platform** terlebih dahulu (untuk mengelola organisasi, langganan, pengaturan situs, dan artikel SEO):

```bash
php artisan platform:admin admin@domainanda.com --name="Admin Platform"
# atau tentukan kata sandi sendiri:
php artisan platform:admin admin@domainanda.com --name="Admin Platform" --password="GantiDenganSandiYangKuat123!"
```

Bila ingin membuat owner organisasi langsung lewat Terminal, sertakan `organization_id` (migrasi `000023` membuat organisasi default `Herakos`):

```bash
php artisan tinker --execute="$org = App\Models\Organization::first(); App\Models\User::create(['organization_id' => $org?->id, 'name' => 'Nama Pemilik', 'email' => 'pemilik@domainanda.com', 'password' => 'GantiDenganSandiYangKuat123!', 'role' => 'manager', 'is_active' => true, 'email_verified_at' => now()]);"
```

(kata sandi otomatis di-hash oleh cast `hashed` pada model `User`).

Setelah itu login sebagai admin platform di `/masuk` (diarahkan ke `/platform`):

1. **Pengaturan Situs** (`/platform/pengaturan`) — nama situs, tagline, deskripsi, nomor WhatsApp utama, alamat, footer.
2. **Organisasi & Langganan** (`/platform`) — kelola paket/status/tanggal berakhir organisasi, aktifkan permintaan paket.
3. **Artikel SEO** (`/platform/artikel`) — tulis artikel panduan yang tampil di `/artikel` dan sitemap.

Lalu login sebagai owner organisasi:

1. **Langganan** (`/manage/langganan`) — cek status & batas paket, kirim permintaan paket.
2. **Pengaturan** (`/manage/pengaturan`) — rekening bank resmi per properti.
3. **Properti** (`/manage/properti`) — buat properti, unit, fasilitas, publikasi.
4. **QRIS** (`/manage/qris`) — unggah gambar QRIS statis resmi merchant per properti (atau tempel payload) dan uji preview nominal sebelum diaktifkan.
5. **Staf** (`/manage/staf`) — undang staf dan tetapkan preset/izin per properti.

> Untuk uji coba/demo di server staging, `php artisan migrate:fresh --seed --force` boleh dijalankan, tetapi ganti semua kata sandi demo dan hapus data demo sebelum produksi.

## 6. Symlink Storage & Bukti Pembayaran

- Foto properti & galeri disimpan di disk `public` (`storage/app/public`) dan diakses lewat URL `/storage/...`. Di Laravel 13, `php artisan storage:link` membuat symlink `public/storage → storage/app/public`.
- Bukti pembayaran & kuitansi pengeluaran disimpan di disk `local` (`storage/app/private`) — **tidak pernah terekspos langsung**; diakses lewat route terautentikasi (`/manage/pembayaran/{id}/bukti`, `/manage/pengeluaran/{id}/bukti`).
- Jika hosting menonaktifkan `symlink()`, buat symlink lewat SSH: `cd public && ln -s ../storage/app/public storage`. Jika tetap tidak bisa, opsi terakhir: buat folder `public/storage` biasa dan ubah root disk `public` di `config/filesystems.php` menjadi `public_path('storage')`, lalu pindahkan isi `storage/app/public` ke sana (jalankan ulang `php artisan config:cache`).

## 7. Cron Jobs

Tambahkan **satu** Cron Job di cPanel (Cron Jobs → Add New Cron Job), setiap menit:

```cron
* * * * * cd /home/USER/herakos && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

Sesuaikan `/home/USER/herakos` dan path binary PHP (misalnya `/opt/alt/php84/usr/bin/php`). Jangan pakai `php` polos jika versi default hosting bukan 8.3/8.4.

Scheduler di `routes/console.php` (timezone aplikasi `Asia/Jakarta`) akan menjalankan:

| Command | Jadwal | Fungsi |
|---|---|---|
| `bookings:expire` | tiap 5 menit | Hold `pending_payment` lewat waktu → `expired` |
| `invoices:generate` | harian 01:00 | Generate tagihan periode berikutnya (idempoten, H-7/H-30) |
| `fees:apply` | harian 01:30 | Terapkan denda keterlambatan sekali pada tagihan lewat jatuh tempo + masa tenggang |
| `reminders:send` | harian 08:00 | Email pengingat H-3, H, dan overdue (overdue diulang tiap 7 hari) |
| `queue:work --stop-when-empty --tries=3` | tiap menit | Memproses antrean email/notifikasi (`queue_connection=database`) |

Verifikasi lewat Terminal:

```bash
php artisan schedule:list
# uji manual
php artisan bookings:expire
php artisan invoices:generate
php artisan fees:apply
php artisan reminders:send
```

Catatan: `reminders:send` membutuhkan tabel `invoices.reminder_h3_at`, `reminder_due_at`, `reminder_overdue_at` (sudah ada di migrasi `add_reminder_columns_to_invoices_table`). `fees:apply` membutuhkan kolom denda pada `properties`/`invoices` dan tabel `maintenance_tickets`, `announcements`, serta kolom penyelesaian deposit pada `tenancies` (migrasi `2026_12_30_000016`–`000019`). Fitur 2FA owner/staf membutuhkan kolom `two_factor_*` pada `users` (migrasi `2026_12_30_000020`), rencana cicilan membutuhkan tabel `invoice_installments` + kolom `payments.installment_id` (migrasi `000021`), rekonsiliasi membutuhkan tabel `bank_mutations` (migrasi `000022`), SaaS multi-tenant membutuhkan tabel `organizations` + kolom `organization_id`/`is_platform_admin` (migrasi `2026_12_31_000023`), dan artikel SEO membutuhkan tabel `articles` (migrasi `2026_12_31_000024`). Jalankan `php artisan migrate --force` saat upgrade. Manajemen perangkat/sesi login di Profil memerlukan `SESSION_DRIVER=database` (default proyek) dan tabel `sessions` (sudah ada di migrasi bawaan Laravel) — pastikan `.env` produksi tidak mengganti driver sesi ke `file`/`cookie` bila fitur ini ingin dipakai. Impor data awal tidak memerlukan ekstensi tambahan (pembaca XLSX memakai `ZipArchive` yang juga dipakai ekspor laporan); pastikan `upload_max_filesize`/`post_max_size` cukup (lihat Bagian 8). Pengiriman email memakai `notify_email()` yang menelan error dan mencatatnya ke log sehingga kegagalan SMTP tidak menggagalkan scheduler.

## 8. Batas Upload & PHP

Di cPanel (*MultiPHP INI Editor*) pastikan:

```ini
upload_max_filesize = 8M
post_max_size = 10M
max_execution_time = 60
memory_limit = 256M
```

Bukti pembayaran maksimal **5 MB** (jpg, jpeg, png, pdf), foto properti juga dibatasi di validasi aplikasi. Zona waktu diatur di `config/app.php` (`Asia/Jakarta`), tidak perlu mengubah `date.timezone` PHP.

### Web Push & Antrean

- Sejak v1.1.0, notifikasi Web Push dikirim lewat antrean (`jobs` — job `SendWebPushNotification`) agar request pengguna tidak menunggu layanan push browser.
- Cron `queue:work --stop-when-empty --tries=3` di tabel atas sudah memproses antrean ini setiap menit. Dengan Cron, push dapat tertunda maksimal ±1 menit.
- Bila menginginkan pengiriman instan, gunakan `QUEUE_CONNECTION=sync` di `.env` (push dikirim saat request, tanpa antrean) atau jalankan worker antrean berkelanjutan (mis. Supervisor di VPS). Jangan lupa `php artisan queue:restart` setelah deploy perubahan kode yang memengaruhi job.
- Notifikasi in-app & email tetap real-time tanpa menunggu antrean.

## 9. Update / Rilis Berikutnya

1. Build aset di lokal: `npm run build`.
2. Unggah file yang berubah (termasuk `public/build/` dan `vendor/` bila ada dependensi baru).
3. Di Terminal server:
   ```bash
   cd ~/herakos
   php artisan optimize:clear
   php artisan migrate --force
   php artisan storage:link      # bila belum ada
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
4. Jika frontend berubah, lakukan hard refresh browser (Ctrl+F5) atau cek hash file di `public/build/manifest.json`.

## 10. Backup & Keamanan

- **Backup rutin**: database MySQL (cPanel Backup / phpMyAdmin), folder `storage/app` (foto + bukti pembayaran privat), dan file `.env`.
- **VAPID**: kunci privat Web Push (`VAPID_PRIVATE_KEY`) disimpan di `.env`; backup dan jangan menggantinya setelah pengguna berlangganan (langganan push lama menjadi tidak valid).
- **`APP_KEY`**: dipakai untuk enkripsi payload QRIS statis. **Jangan mengganti `APP_KEY`** setelah ada QRIS tersimpan; jika terpaksa diganti, QRIS harus diinput ulang oleh owner.
- **Ganti kredensial demo** bila pernah menjalankan seeder di server.
- Pastikan `APP_DEBUG=false`, `APP_ENV=production`, HTTPS aktif, dan akses direktori `storage`/`bootstrap/cache` tidak terekspos dari web.
- Batasi akses `/manage`, `/portal`, `/masuk` sesuai kebutuhan (rate limit login 10 percobaan/menit sudah aktif).
- Semua pembayaran (QRIS maupun transfer) dikonfirmasi **manual** oleh staf berizin; tidak ada webhook/settlement otomatis.

## 11. Checklist Go-Live

Centang semuanya sebelum mengumumkan situs ke pelanggan:

- [ ] **Uji scan QRIS nyata**: buka `/manage/qris` → Preview nominal kecil (mis. Rp 1.000–Rp 5.000) → scan dengan minimal dua aplikasi dompet/bank berbeda. Pastikan nominal yang muncul di aplikasi sama persis. Sediakan transfer bank sebagai cadangan.
- [ ] **Ganti data demo**: hapus akun `@herakos.test` & seluruh data contoh (properti, unit, penghuni, booking, tagihan, pengeluaran), lalu isi properti, rekening, QRIS, dan konten situs yang sebenarnya lewat dashboard.
- [ ] **Akun owner asli** dibuat (lihat Bagian 5) dengan kata sandi kuat; akun demo tidak dipakai di produksi.
- [ ] **`.env` produksi**: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domainanda.com`, `APP_NAME=Herakos`, kredensial MySQL, SMTP nyata, `SESSION_SECURE_COOKIE=true` (setelah HTTPS aktif).
- [ ] **Cache konfigurasi**: `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
- [ ] **`APP_KEY` dibackup** dan tidak akan diganti setelah QRIS tersimpan (payload QRIS terenkripsi dengan kunci ini).
- [ ] **Cron `schedule:run`** berjalan tiap menit dengan binary PHP 8.3/8.4 yang benar; cek `php artisan schedule:list` dan log.
- [ ] **`storage:link`** aktif: foto properti tampil di website publik; bukti pembayaran privat tidak dapat diakses lewat URL `/storage/...` (coba buka URL bukti langsung → harus 403/404).
- [ ] **Uji alur utama**: undangan staf & penghuni, reset kata sandi via SMTP, booking publik → unggah bukti DP → verifikasi → check-in → tagihan pertama → portal penghuni membayar → verifikasi → laporan kas.
- [ ] **Ekspor laporan** CSV/XLSX/PDF berhasil dari server (cek `storage/logs/laravel.log` bila gagal).
- [ ] **HTTPS + redirect** aktif, `robots.txt` dan `sitemap.xml` mengarah ke domain produksi.
- [ ] **PWA**: `public/sw.js`, `public/offline.html`, `public/site.webmanifest`, `public/icons/`, dan `public/images/pwa/` terunggah; buka situs via HTTPS → pasang aplikasi dari browser → aktifkan notifikasi browser → uji halaman offline. Saat memperbarui `offline.html`/ikon/manifest, naikkan `VERSION` di `public/sw.js`.
- [ ] **Web Push (VAPID)**: `php artisan webpush:vapid --write` sudah dijalankan (cek `VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY` di `.env`), `config:cache` diulang, lalu uji di PWA/browser: aktifkan notifikasi → pastikan status **"Notifikasi browser & push aktif"** → tutup aplikasi → picu notifikasi (mis. kirim pesan dari form publik atau minta rekan mengirim bukti pembayaran) → notifikasi sistem harus tetap masuk. Pastikan server dapat melakukan koneksi HTTPS keluar ke layanan push browser (FCM/Mozilla/Apple/WNS).
- [ ] **Backup** database MySQL + `storage/app` + `.env` terjadwal, dan tes restore sekali.

## 12. Troubleshooting Cepat

| Gejala | Penyebab umum | Solusi |
|---|---|---|
| 500 setelah upload | `.env` salah / `APP_KEY` kosong / permission `storage` | Cek `storage/logs/laravel.log`, jalankan `php artisan key:generate --force`, `chmod -R u+rwX storage bootstrap/cache` |
| Halaman tampil tanpa CSS/JS atau "Unable to locate file in Vite manifest" | `public/build` tidak terunggah atau document root bukan `public/` | Unggah `public/build`, arahkan document root ke `public/`, jalankan `php artisan view:clear` |
| Foto properti 404 | `public/storage` symlink belum ada | `php artisan storage:link` (lihat bagian 6) |
| Email tidak terkirim | SMTP salah / cron belum jalan / queue menumpuk | Cek log, `php artisan schedule:list`, `php artisan queue:work --stop-when-empty` manual |
| Tagihan/booking tidak otomatis berubah | Cron belum aktif | Pastikan cron `schedule:run` tiap menit memakai binary PHP 8.3/8.4 yang benar |
| Login selalu kembali ke halaman masuk | `SESSION_SECURE_COOKIE=true` padahal belum HTTPS, atau session driver database belum migrasi | Set `false` sementara / cek HTTPS / jalankan `php artisan migrate --force` |
| QRIS valid ditolak saat disimpan | Payload terpotong/tercampur spasi baris atau CRC salah | Salin ulang payload utuh dari sumber resmi; upload gambar QRIS agar dibaca otomatis oleh `jsqr` |
| Error "No application encryption key" | `.env` belum diisi `APP_KEY` | `php artisan key:generate --force` lalu `php artisan config:cache` |
| Ekspor PDF gagal / 500 | Ekstensi `dom`/`gd`/`mbstring` tidak aktif, atau direktori cache Dompdf tidak dapat ditulis | Aktifkan ekstensi di MultiPHP, cek `storage/logs/laravel.log`, pastikan `vendor/dompdf/dompdf/lib/fonts` dapat ditulis (atau jalankan `composer install --no-dev` ulang) |
| Ekspor Excel (.xlsx) gagal | Ekstensi `zip` tidak aktif | Aktifkan ekstensi `zip` di MultiPHP lalu restart PHP-FPM |
| Email reset kata sandi tidak masuk | SMTP belum benar / masuk folder spam / `MAIL_MAILER=log` | Periksa konfigurasi SMTP di `.env` & log; di lokal tautan reset ada di `storage/logs/laravel.log` |
| `dompdf/dompdf` tidak ditemukan setelah update | `vendor/` lama belum diperbarui | Jalankan `composer install --no-dev --optimize-autoloader` lalu `php artisan optimize:clear` |
| PWA tidak bisa dipasang / service worker tidak terdaftar | Situs diakses via HTTP biasa, atau `public/sw.js` belum terunggah | Pastikan HTTPS aktif (AutoSSL), unggah `sw.js`, `offline.html`, `site.webmanifest`, `icons/`, `images/pwa/`, lalu hard refresh |
| Notifikasi browser tidak muncul | Izin notifikasi belum diberikan, PWA/tab tidak sedang terbuka, atau VAPID belum diisi | Klik **Aktifkan notifikasi** di dropdown lonceng dan izinkan di pengaturan situs browser. Tanpa VAPID, notifikasi hanya berjalan saat aplikasi terbuka (polling 45 detik) |
| `webpush:vapid` gagal "Unable to create the key" (Windows lokal) | Ekstensi OpenSSL Windows tidak menemukan `openssl.cnf` | Setel environment variable `OPENSSL_CONF` ke `<folder PHP>\\extras\\ssl\\openssl.cnf`, lalu jalankan ulang command. Di server Linux umumnya langsung berhasil |
| Notifikasi Web Push tidak terkirim | Server tidak bisa koneksi keluar ke layanan push, kunci VAPID berubah, atau langganan perangkat sudah kedaluwarsa | Cek `storage/logs/laravel.log` (pesan "Web Push gagal dikirim"); pastikan `VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY` tidak berubah setelah pengguna berlangganan, lalu minta pengguna mematikan & mengaktifkan ulang notifikasi push di perangkatnya. Langganan kedaluwarsa (404/410) otomatis dihapus |
