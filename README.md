<img src="public/images/logo/herakos-og.png" alt="Herakos — aplikasi manajemen kos & kontrakan multi-properti" width="100%">

# Herakos

**Aplikasi manajemen kos & kontrakan multi-properti** untuk pemilik, staf, dan penghuni: website publik + booking online, dashboard multi-properti dengan izin per staf, portal penghuni, QRIS nominal dinamis, tagihan otomatis, pengeluaran, dan laporan keuangan berbasis kas.

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net)
[![React](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)](https://react.dev)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-v3-9553E9)](https://inertiajs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![CI](https://github.com/herayafpm/herakos/actions/workflows/ci.yml/badge.svg)](https://github.com/herayafpm/herakos/actions/workflows/ci.yml)
[![Tests](https://img.shields.io/badge/tests-209_passing_%2B_10_E2E-brightgreen)](#pengujian--kualitas-kode)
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

Semua tangkapan layar diambil dari data demo (`php artisan migrate:fresh --seed`) — desktop 1440×900 dan mobile 390×844. Lihat semua (56 berkas, termasuk perpanjangan sewa, preferensi notifikasi, halaman legal & 404, laporan kerusakan, pengumuman, deposit check-out, tagihan berdenda, impor data, verifikasi dua langkah, rencana cicilan, rekonsiliasi mutasi, sesi login, log aktivitas, kalender ketersediaan unit, artikel SEO, halaman harga, pendaftaran SaaS, dan dashboard admin platform) di [`docs/screenshots`](docs/screenshots).

![Beranda website publik Herakos](docs/screenshots/01-beranda.jpg)

| Dashboard pengelola + notifikasi in-app | Laporan keuangan berbasis kas |
| --- | --- |
| ![Dashboard Herakos dengan notifikasi](docs/screenshots/22-notifikasi.jpg) | ![Laporan keuangan Herakos](docs/screenshots/14-laporan.jpg) |
| **Booking online & pembayaran DP via QRIS dinamis** | **QRIS dinamis per properti (khusus owner)** |
| ![Halaman booking DP](docs/screenshots/04-booking-dp.jpg) | ![Kelola QRIS dinamis](docs/screenshots/15-qris.jpg) |
| **Portal penghuni — tagihan & pembayaran** | **Detail properti & unit (website publik)** |
| ![Portal penghuni](docs/screenshots/20-portal-tagihan-bayar.jpg) | ![Detail properti dan daftar unit](docs/screenshots/03b-detail-unit.jpg) |

| Tampilan mobile (dashboard, tagihan, portal) | PWA — halaman offline |
| --- | --- |
| <img src="docs/screenshots/24-mobile-dashboard.jpg" alt="Dashboard Herakos di ponsel" width="240"> <img src="docs/screenshots/25-mobile-tagihan.jpg" alt="Daftar tagihan di ponsel" width="240"> <img src="docs/screenshots/26-mobile-portal-bayar.jpg" alt="Pembayaran portal di ponsel" width="240"> | <img src="docs/screenshots/27-offline.jpg" alt="Halaman offline Herakos" width="240"> |

## Fitur Utama

### Website publik (tanpa login)
- Beranda dengan pencarian cepat, statistik, dan properti unggulan.
- Katalog properti dengan filter kata kunci, jenis (kos / kontrakan / campuran), kota, dan harga maksimum.
- Detail properti: galeri foto, deskripsi, fasilitas, daftar unit beserta status ketersediaan, informasi DP, rekening resmi, tombol WhatsApp (`wa.me`), peta, serta form "Tanya / ingin survei".
- Halaman booking publik: rincian booking, hitung mundur hold slot, QRIS dinamis atau rekening transfer, unggah bukti DP, dan pembatalan.
- SEO: meta dinamis, Open Graph/Twitter Card, `sitemap.xml`, `robots.txt`, canonical, dan gambar OG Herakos.
- Halaman **Kebijakan Privasi** & **Syarat & Ketentuan**, persetujuan di form minat/booking, embed peta Google Maps (bila koordinat properti diisi), serta halaman error kustom 403/404/419/429/500/503 bergaya Herakos.
- **Konten SEO / Artikel** (`/artikel` & `/artikel/{slug}`): artikel panduan berformat Markdown yang dikelola admin platform dari `/platform/artikel` (judul, slug, kategori, ringkasan, isi, sampul, meta title/description, jadwal terbit). Halaman publik dilengkapi breadcrumb, pencarian & filter kategori, halaman terkait, metadata Open Graph `article`, JSON-LD `BlogPosting` + `BreadcrumbList`, penghitung tampilan, dan entri `sitemap.xml`. Seeder menyertakan 4 artikel contoh.
- **Halaman Harga & Pendaftaran SaaS** (`/harga`, `/daftar`): tabel paket Starter/Pro/Bisnis, FAQ, dan formulir pendaftaran organisasi baru (uji coba 14 hari) yang langsung membuat organisasi + akun owner.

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
- **Kuitansi pembayaran PDF** — setiap pembayaran terverifikasi dapat diunduh sebagai kuitansi resmi (nomor `KW-YYYYMMDD-#####`, terbilang rupiah, metode, verifikator) oleh pengelola maupun penghuni dari portal.
- **Dokumen PDF tagihan & kontrak sewa** — owner/staf berizin dapat mengunduh **invoice/tagihan PDF** (`/manage/tagihan/{invoice}/pdf`) dan **Surat Perjanjian Sewa PDF** (`/manage/kontrak/{tenancy}/pdf`); penghuni dapat mengunduh tagihannya (`/portal/tagihan/{invoice}/pdf`) dan kontraknya (`/portal/kontrak/{tenancy}/pdf`) dari portal. Invoice memuat rincian biaya sewa, denda, total/dibayar/sisa, jadwal cicilan (bila ada), dan rekening pembayaran; kontrak memuat para pihak, objek sewa, jangka waktu, harga sewa, denda, deposit, pasal hak/kewajiban, serta kolom tanda tangan.
- **Rencana cicilan tagihan** — owner/staf (`invoices.manage`) dapat membagi sisa tagihan menjadi 2–12 cicilan bulanan (tanggal jatuh tempo pertama dapat diatur; nominal dibagi rata dengan pembulatan tepat di cicilan terakhir). Penghuni memilih cicilan mana pun untuk dibayar lebih dulu dari portal (`?cicilan={id}`); nominal QRIS dinamis/transfer mengikuti cicilan terpilih dan tiap cicilan memiliki status sendiri (Belum bayar/Sebagian/Terlambat/Lunas). Pembayaran manual pengelola juga dialokasikan ke cicilan; rencana hanya dapat dihapus bila belum ada pembayaran pending/terverifikasi pada cicilan. Denda keterlambatan otomatis ditambahkan ke cicilan terakhir yang belum lunas.
- **Pengingat tagihan via WhatsApp** — tautan `wa.me` siap kirim (berisi nama penghuni, nomor tagihan, properti/unit, sisa tagihan, dan jatuh tempo) dari daftar & detail tagihan.
- Verifikasi pembayaran invoice memerlukan `payments.verify`; verifikasi DP booking dapat dilakukan dengan `bookings.verify` atau `payments.verify`.

### SaaS multi-tenant & langganan
- **Organisasi (tenant) terisolasi**: setiap organisasi memiliki `organization_id` pada pengguna & properti; owner hanya melihat/mengelola properti, staf, penghuni, rekening, QRIS, tagihan, log aktivitas, dan mutasi bank milik organisasinya. Staf & penghuni yang dibuat mewarisi organisasi owner; akses lintas organisasi ditolak (403/404) dan notifikasi staf tidak menyeberang organisasi.
- **Pendaftaran mandiri** (`/daftar`): nama bisnis, nama owner, email, kata sandi, dan pilihan paket → organisasi baru berstatus **uji coba 14 hari** (langsung login). Halaman publik `/harga` menjelaskan paket & FAQ.
- **Paket & batas pemakaian**: **Starter** (Rp 99.000/bln, 2 properti, 25 unit), **Pro** (Rp 249.000/bln, 10 properti, 200 unit), **Bisnis** (Rp 499.000/bln, 50 properti, 1.000 unit). Pembuatan properti/unit (termasuk impor unit) melebihi batas ditolak dengan pesan jelas.
- **Menu Langganan** (`/manage/langganan`): status organisasi, sisa hari, pemakaian vs batas, pilihan paket, permintaan aktivasi/perpanjangan (tombol **Konfirmasi via WhatsApp**). Aktivasi/pembayaran dikonfirmasi manual oleh admin platform. Saat langganan kedaluwarsa/ditangguhkan, owner diarahkan ke halaman Langganan; staf organisasi tersebut mendapat 403.
- **Admin platform** (`/platform`, akun `role=platform` / `is_platform_admin`): daftar organisasi (owner, paket, status, pemakaian, permintaan paket), kelola paket/status/tanggal berakhir/catatan, aktifkan 30 hari, pengaturan identitas situs platform (`/platform/pengaturan`), dan CRUD artikel SEO (`/platform/artikel`). Buat admin dengan `php artisan platform:admin email@domain --name="Nama"`.
- **Pengaturan situs** (nama situs, tagline, WhatsApp utama, alamat, footer) kini dikelola admin platform; owner organisasi hanya mengelola rekening bank per properti di `/manage/pengaturan`.

### Multi-properti, staf & izin granular
- Owner (`role = manager`) mengelola seluruh properti dalam organisasinya; staf (`role = staff`) hanya mengakses properti yang ditugaskan.
- Preset per properti: **Admin Properti**, **Operasional**, **Keuangan**, dengan opsi izin granular per properti.
- Fitur khusus owner: staf & penugasan, rekening bank, QRIS, pembuatan/penghapusan properti, dan laporan audit staf.
- Undangan akun via tautan aktivasi (berlaku 7 hari) untuk staf dan penghuni.
- **Impor data awal** (khusus owner, `/manage/impor`): unggah **CSV/TXT atau XLSX** untuk **Unit**, **Penghuni**, **Kontrak**, dan **Pembayaran / Saldo Awal**; template CSV & XLSX dapat diunduh dari halaman impor. Impor pembayaran mencocokkan nomor tagihan yang sudah ada (opsional per `cicilan_ke`), mendukung status `verified`/`pending`, dan pembayaran terverifikasi langsung mengurangi sisa tagihan tanpa mengirim notifikasi. Header tidak peka huruf besar/kecil, angka boleh berformat `1.500.000`, tanggal `YYYY-MM-DD` atau `DD/MM/YYYY`. Baris valid disimpan, baris bermasalah (properti/unit tidak ditemukan, duplikat, bentrok kontrak, harga tidak valid) dilewati dan dilaporkan per nomor baris tanpa membatalkan baris lain. Impor kontrak aktif otomatis membuat tagihan pertama; seluruh impor dicatat di audit log (`data.imported`).

### Properti, unit, penghuni & kontrak
- CRUD properti (kos / kontrakan / campuran) lengkap dengan foto, fasilitas, titik peta, publikasi, pengaturan booking & DP.
- CRUD unit: tipe sewa (per kamar / rumah utuh), siklus bulanan/tahunan, harga, deposit, luas, kapasitas, fasilitas, dan status operasional (`active`, `maintenance`, `inactive`).
- Penghuni: data kontak, KTP, alamat, catatan, serta undangan ke portal.
- Kontrak sewa: buat, lihat detail, akhiri kontrak (membatalkan tagihan belum dibayar untuk periode setelah hari ini).
- **Deposit & check-out**: setelah kontrak diakhiri, owner/staf mengisi potongan deposit (0 s.d. nilai deposit) dan catatan; sisa deposit dihitung otomatis sebagai dana dikembalikan, tercatat di audit log, dan penghuni menerima notifikasi (email + in-app).
- **Denda keterlambatan otomatis** per properti: tanpa denda, nominal tetap, atau persentase dari nilai sewa, dengan masa tenggang (0–90 hari). Command `fees:apply` (harian 01:30) menambahkan denda **sekali** ke tagihan yang melewati jatuh tempo + tenggang, memperbarui total tagihan, mencatat audit log, dan memberi tahu penghuni. Rincian biaya sewa + denda tampil di detail tagihan pengelola & portal.
- **Perpanjangan sewa online**: penghuni mengajukan perpanjangan (1–24 siklus) dari portal → pengelola menyetujui/menolak di menu Kontrak. Persetujuan memperpanjang `end_date`, membuat tagihan setiap periode baru, memeriksa bentrok unit dengan booking/kontrak lain, dan mengirim notifikasi; penolakan menyertakan alasan.
- **Kalender ketersediaan unit** (`/manage/kalender`, menu **Kalender**): timeline bulanan per unit berisi **kontrak aktif**, **booking** yang menahan slot (pending/verifikasi/terkonfirmasi), serta **perawatan/nonaktif**; hari kosong dihitung otomatis, filter properti dan navigasi bulan sebelumnya/berikutnya tersedia. Staf hanya melihat unit properti yang ditugaskan dan sesuai izinnya.

### Tagihan, pengeluaran & laporan
- Generator tagihan otomatis (H-7 bulanan, H-30 tahunan) yang idempoten; tagihan dapat dibuat manual dari halaman Tagihan.
- Pengingat jatuh tempo via email: H-3, H, dan lewat jatuh tempo (diulang tiap 7 hari).
- Pengeluaran per properti dengan kategori (dapat ditambah) dan bukti opsional (privat).
- Laporan berbasis kas: pemasukan (DP dihitung **sekali**), pengeluaran, laba-rugi kas, pemasukan per metode/bulan, piutang & umur tunggakan (`1–30`, `31–60`, `> 60` hari), hunian, booking, dan audit staf.
- Filter periode & properti, ringkasan arus kas per metode pembayaran, serta ekspor **CSV, Excel (`.xlsx`), dan PDF** untuk ringkasan, pemasukan, pengeluaran, piutang, serta hunian & booking.
- **Rekonsiliasi mutasi bank & QRIS** (`/manage/rekonsiliasi`, owner atau staf dengan izin keuangan): impor mutasi masuk dari CSV/TXT/XLSX (template tersedia), deteksi duplikat, lalu **cocokkan otomatis** dengan tagihan/cicilan yang sisanya sama persis — memverifikasi bukti pembayaran pending atau membuat pembayaran terverifikasi (dengan notifikasi ke penghuni & audit log). Bila ada beberapa kandidat, keterangan mutasi yang menyebut nomor tagihan/nama penghuni menentukan pilihan; bila tetap ambigu, mutasi dibiarkan **Belum cocok** beserta saran tagihannya dan dapat dicoba ulang atau diabaikan.

### Portal penghuni
- Ringkasan kontrak, tagihan belum lunas, tunggakan, dan status verifikasi.
- Daftar & detail tagihan (termasuk yang terlambat), QRIS dinamis + rekening transfer, unggah bukti pembayaran (JPG/PNG/PDF maks. 5 MB), dan riwayat pembayaran beserta alasan penolakan.
- **Lapor kerusakan**: penghuni membuat tiket dari kontrak aktif (judul, deskripsi, foto opsional maks. 4 MB) di `/portal/laporan`, memantau status & catatan pengelola; pengelola meninjau di `/manage/laporan-kerusakan` (Baru → Diproses → Selesai/Ditolak, wajib alasan bila ditolak).
- **Pengumuman**: pengelola mengirim pengumuman per properti dari `/manage/pengumuman`; penghuni melihatnya di `/portal/pengumuman` dan kartu ringkas di dashboard portal, sekaligus menerima notifikasi email/in-app/Web Push.

### Laporan kerusakan & pengumuman (pengelola)
- Menu **Laporan Kerusakan** (`maintenance.manage`; preset Operasional & Admin Properti): ringkasan jumlah per status, filter properti/status, foto laporan, serta modal tinjau untuk mengubah status + catatan. Penghuni menerima notifikasi saat status berubah.
- Menu **Pengumuman** (`tenants.manage`): kirim pengumuman ke seluruh penghuni dengan kontrak aktif pada properti terpilih; notifikasi dikirim ke tiap penghuni, riwayat dapat dihapus, dan audit log mencatat jumlah penerima.

### Notifikasi in-app, email & browser
- **Pusat notifikasi in-app** — ikon lonceng dengan badge jumlah belum dibaca di header dashboard & portal, dropdown notifikasi terbaru, halaman `/notifikasi` (paginasi), tandai satu/semua dibaca, dan tautan langsung ke halaman terkait.
- Notifikasi otomatis tersimpan untuk: **booking baru**, **bukti DP booking menunggu verifikasi**, **bukti pembayaran tagihan menunggu verifikasi**, **pesan/prospek baru**, serta hasil verifikasi/penolakan pembayaran, tagihan baru, kontrak berakhir, dan undangan (untuk pengguna terdaftar). Penerima notifikasi operasional mengikuti izin per properti (`bookings.view`, `bookings.verify`, `payments.verify`, `inquiries.manage`).
- **Web Push (VAPID) + notifikasi browser** — tombol **Aktifkan notifikasi (termasuk saat app tertutup)** meminta izin Notification API lalu berlangganan `PushManager` (disimpan di tabel `push_subscriptions`). Server mengirim Web Push lewat `minishlink/web-push ^11` (VAPID ES256 + `aes128gcm`) ke FCM/Mozilla/Apple/WNS, sehingga notifikasi sistem **tetap masuk walau PWA/aplikasi tertutup**; klik notifikasi membuka halaman terkait. Langganan kedaluwarsa (HTTP 404/410) dihapus otomatis, dan tombol **Matikan push** menghentikan langganan perangkat.
- **Fallback tanpa VAPID** — bila kunci VAPID belum diisi, notifikasi browser tetap bekerja via polling 45 detik selama aplikasi terbuka.
- **Preferensi & perangkat push**: pengguna dapat memilih kategori yang dikirim sebagai push (Booking, Pembayaran, Tagihan, Pesan & prospek, Akun, Pengumuman & informasi properti) di Profil, melihat/menghapus perangkat berlangganan di `/notifikasi`, dan mengirim **notifikasi uji** untuk memastikan perangkat menerima push. Pengiriman Web Push diproses lewat antrean (`SendWebPushNotification`) agar request tidak tertunda.
- Email tetap dikirim untuk kejadian penting dengan tema email bermerek Herakos (mailer `log` di lokal, SMTP di produksi).

### Tampilan mobile & PWA
- **Mobile-first responsif** di seluruh halaman: drawer navigasi dashboard/portal, kartu bertumpuk, tabel dengan scroll horizontal, form & modal ramah sentuh — diverifikasi E2E di viewport 390×844 tanpa overflow horizontal.
- **Installable PWA**: `site.webmanifest` (ikon 192/512, shortcut Cari Properti & Masuk, screenshot wide/narrow), tombol **Pasang aplikasi** saat browser mendukung (`beforeinstallprompt`), `theme-color`, apple-touch-icon.
- **Service worker** (`/sw.js`): cache aset statis `/build/`, `/images/`, `/icons/`; foto `/storage/` stale-while-revalidate; navigasi network-first dengan fallback **halaman offline** (`/offline.html`). Halaman terautentikasi & respons Inertia tidak pernah di-cache.
- **Saat offline**: navigasi halaman menampilkan halaman "Anda sedang offline" dengan tombol coba lagi; data terbaru kembali tersedia setelah terhubung ke internet.

### Akun & scheduler
- Login/logout, undangan aktivasi akun (berlaku 7 hari), profil, dan **reset kata sandi mandiri** lewat tautan email (berlaku 60 menit, sekali pakai, rate limit).
- **Perangkat & sesi login**: kartu di **Profil** menampilkan sesi aktif (perangkat/browser, IP, terakhir aktif) tanpa pernah mengirim ID sesi mentah ke frontend (hanya HMAC). Pengguna dapat **mengeluarkan** sesi perangkat lain satu per satu atau sekaligus; sesi saat ini tidak dapat dikeluarkan dari daftar. Mengganti kata sandi otomatis mengeluarkan semua sesi perangkat lain. Memerlukan `SESSION_DRIVER=database` (default proyek); bila driver lain, kartu menampilkan informasi bahwa fitur memerlukan driver database.
- **Verifikasi dua langkah (2FA) untuk owner & staf**: aktifkan dari **Profil** dengan memindai kode QR (atau memasukkan kunci manual) di aplikasi autentikator TOTP (Google Authenticator, Authy, Microsoft Authenticator, 1Password) lalu konfirmasi kode 6 digit. Tersedia 8 kode pemulihan sekali pakai (dapat dibuat ulang), login meminta kode TOTP/kode pemulihan setelah kata sandi, kode TOTP tidak dapat dipakai ulang (anti-replay), dan 2FA dapat dinonaktifkan dengan kata sandi + kode. Rahasia & kode pemulihan disimpan terenkripsi (`APP_KEY`) dan tidak pernah diserialisasi ke frontend. Akun penghuni portal tidak memakai 2FA.
- **Log Aktivitas** (khusus owner, `/manage/log-aktivitas`): halaman audit terpusat dengan filter **pengguna**, **aksi**, **properti**, **rentang tanggal**, dan **kata kunci** (deskripsi/aksi), paginasi 30 baris, detail perubahan (JSON) yang dapat dibuka per baris, subjek, dan alamat IP.
- Scheduler (`routes/console.php`, zona waktu `Asia/Jakarta`): kedaluwarsa hold booking tiap 5 menit, generate tagihan harian 01:00, denda keterlambatan harian 01:30, pengingat harian 08:00, dan pemroses antrean tiap menit.
- Halaman Inertia dimuat *lazy* per halaman (code splitting) sehingga bundle awal ringan.

Penjelasan lengkap setiap modul ada di **[`docs/FITUR.md`](docs/FITUR.md)**, sedangkan langkah pemakaian per peran ada di **[`docs/PANDUAN_PENGGUNAAN.md`](docs/PANDUAN_PENGGUNAAN.md)**.

## Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 13 (`laravel/framework ^13.17`), PHP 8.3+ (dikembangkan dengan PHP 8.4) |
| Database | SQLite (lokal & test), MySQL/MariaDB (produksi) |
| Website publik | Blade, Tailwind CSS 4, Alpine.js, font Plus Jakarta Sans |
| Dashboard & portal | Inertia.js v3 (`inertiajs/inertia-laravel ^3.8`, `@inertiajs/react ^3.12`), React 19, TypeScript 7, Vite 8, Tailwind CSS 4, `lucide-react` |
| QR & PDF | `endroid/qr-code ^6.1` (render SVG), `jsqr` (membaca QRIS dari gambar di browser), `dompdf/dompdf ^3.1` (ekspor PDF laporan) |
| Auth & izin | Kustom — login/logout, undangan set password, reset kata sandi via email, middleware role, izin per properti |
| Antrean & email | `QUEUE_CONNECTION=database`, Laravel Notification (mailer `log` di lokal) |
| PWA, notifikasi & push | Web App Manifest, Service Worker (`push`, `notificationclick`, cache aset + halaman offline), Notification API, database notifications Laravel, Web Push VAPID (`minishlink/web-push ^11`, `aes128gcm`), polling 45 detik sebagai fallback |
| Pengujian & CI | PHPUnit 12 (209 test, 2.775 assertion), Playwright (10 skenario E2E termasuk mobile, PWA offline, notifikasi, admin platform), TypeScript `tsc`, Laravel Pint, GitHub Actions CI + CodeQL + Dependabot |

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
php artisan webpush:vapid --write   # opsional: kunci Web Push (VAPID) untuk notifikasi saat PWA tertutup

npm install
npm run build                   # PowerShell: npm.cmd run build

php artisan serve
```

Buka <http://localhost:8000>. Untuk pengembangan frontend dengan hot reload, jalankan `npm run dev` dan `php artisan serve` di dua terminal. Saat mengubah kode PHP di produksi/lokal, format dengan `vendor/bin/pint` (`vendor\bin\pint --format agent` di PowerShell).

> **Catatan kunci VAPID:** tanpa `VAPID_PUBLIC_KEY`/`VAPID_PRIVATE_KEY`, aplikasi tetap berjalan dan notifikasi browser memakai fallback polling saat aplikasi terbuka. Di Windows, bila `webpush:vapid` gagal dengan pesan "Unable to create the key", setel `OPENSSL_CONF` ke berkas `extras/ssl/openssl.cnf` di folder instalasi PHP Anda sebelum menjalankan command (mis. `$env:OPENSSL_CONF = "C:\php\extras\ssl\openssl.cnf"`). Jangan mengganti kunci VAPID setelah pengguna berlangganan karena semua langganan push lama menjadi tidak valid.

> **Catatan `APP_URL`:** aset foto properti & tautan memakai `APP_URL` dari `.env`. Jika menjalankan di host/port berbeda (mis. `127.0.0.1:8000`), sesuaikan `APP_URL` agar gambar tidak gagal dimuat.

## Kredensial Demo

`php artisan migrate:fresh --seed` membuat data demo: 3 properti (Kos Melati Jaya, Griya Asri Kontrakan, Kos Putri Anggrek), 12 unit, 4 penghuni, 4 kontrak, 13 tagihan, 13 pembayaran, 5 booking (semua status utama), 17 pengeluaran, 3 prospek, 2 QRIS statis, dan 3 penugasan staf.

| Peran | Email | Kata sandi | Catatan |
| --- | --- | --- | --- |
| Owner / Manager | `owner@herakos.test` | `password` | Akses penuh semua properti, staf, rekening, QRIS, audit |
| Staf — Operasional | `operasional@herakos.test` | `password` | Ditugaskan di **Kos Melati Jaya** (preset Operasional) |
| Staf — Keuangan | `keuangan@herakos.test` | `password` | Ditugaskan di **Kos Melati Jaya** & **Griya Asri Kontrakan** (preset Keuangan) |
| Penghuni | `penghuni@herakos.test` | `password` | Portal penghuni (Budi Santoso, Kos Melati Jaya) |
| Admin Platform | `platform@herakos.test` | `password` | Operator SaaS: organisasi, langganan, pengaturan situs, artikel SEO (bukan pengelola properti) |

> **Penting:** kredensial di atas hanya untuk pengembangan/demo. Jangan menjalankan `DatabaseSeeder` di produksi dan ganti semua kata sandi demo. Panduan membuat owner pertama di server ada di [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md).

### Alur coba cepat (5 menit)

1. Masuk sebagai **owner**, buka **Dashboard** untuk melihat ringkasan dan antrean verifikasi.
2. Buka **Tagihan**, pilih tagihan yang memiliki penanda **Ada bukti menunggu verifikasi** → klik **Verifikasi** pada pembayaran QRIS.
3. Buka **Laporan** untuk melihat perubahan pemasukan & laba-rugi kas, lalu coba **Ekspor laporan** (CSV / Excel / PDF).
4. Buka halaman publik `/properti/kos-melati-jaya`, pilih unit tersedia, isi form booking → halaman `/booking/{token}` menampilkan QRIS dinamis dengan nominal DP.
5. Masuk sebagai **penghuni** untuk melihat portal dan membayar tagihan (QRIS dinamis / transfer + unggah bukti).

## Menjalankan Aplikasi & Scheduler

Di lokal, jalankan scheduler dengan `php artisan schedule:work` (atau jalankan command satu per satu). Di produksi cukup satu Cron `php artisan schedule:run` setiap menit — lihat [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md).

| Command | Jadwal | Fungsi |
| --- | --- | --- |
| `php artisan bookings:expire` | tiap 5 menit | Hold `pending_payment` yang melewati `expires_at` → `expired` |
| `php artisan invoices:generate` | harian 01:00 | Membuat tagihan periode berikutnya (idempoten, H-7 bulanan / H-30 tahunan) |
| `php artisan fees:apply` | harian 01:30 | Menerapkan denda keterlambatan sekali pada tagihan yang melewati jatuh tempo + masa tenggang |
| `php artisan reminders:send` | harian 08:00 | Pengingat tagihan H-3, H, dan lewat jatuh tempo (diulang tiap 7 hari) |
| `php artisan queue:work --stop-when-empty --tries=3` | tiap menit | Memproses antrean email/notifikasi (`QUEUE_CONNECTION=database`) |

Semua command dapat dijalankan manual kapan saja (aman & idempoten). Pengiriman email di lokal tercatat di `storage/logs/laravel.log` karena `MAIL_MAILER=log`. Notifikasi **Web Push** dikirim lewat antrean (`SendWebPushNotification`), sehingga diproses oleh `queue:work` pada Cron yang sama (di lokal: `php artisan queue:work --stop-when-empty`); untuk pengiriman instan di produksi, jalankan worker antrean secara berkelanjutan (mis. Supervisor) atau `QUEUE_CONNECTION=sync`.

## Pengujian & Kualitas Kode

```bash
php artisan test                      # 209 test, 2.775 assertion (SQLite in-memory)
npx tsc --noEmit                      # type-check TypeScript
vendor/bin/pint --format agent        # format kode PHP (Laravel Pint)
npm run build                         # build aset produksi ke public/build

# E2E (Playwright): butuh data demo & aset build
php artisan migrate:fresh --seed --force
php artisan storage:link
npm run test:e2e                      # Windows PowerShell dengan Chrome lokal: $env:PLAYWRIGHT_CHANNEL='chrome'
```

**Cakupan test:** `QrisPayloadService` (CRC16, tag dinamis, validasi payload), `BookingService` (hold, anti-overbooking, DP, verifikasi/tolak, konversi, kedaluwarsa), `BillingService`, `PaymentService`, kontrol akses & izin staf, `ReportService` & `ReportExportTest` (DP dihitung sekali, aging piutang, ekspor CSV/XLSX/PDF, otorisasi ekspor), `PasswordResetTest` (tautan reset, kedaluwarsa, sekali pakai), `InvoiceReminderTest` (tautan WhatsApp), `NotificationCenterTest` (notifikasi in-app, izin penerima, tanda baca, isolasi antar pengguna), `WebPushTest` (command VAPID, langganan push per perangkat & perpindahan akun, shared props kunci publik, pengiriman payload via PSR-18 client palsu, penghapusan langganan kedaluwarsa 410, fallback tanpa VAPID), `NotificationPreferencesTest` (preferensi kategori push, antrean job push, notifikasi uji, hapus perangkat milik sendiri), `RenewalTest` (pengajuan & persetujuan/penolakan perpanjangan, pembuatan tagihan baru, bentrok unit, hak akses), `PaymentReceiptTest` (kuitansi PDF hanya untuk pembayaran terverifikasi, isolasi antar penghuni, terbilang), `ManagerCrudTest` (CRUD properti, unit, penghuni, staf & penugasan, pengaturan & rekening, prospek), `DepositSettlementTest` (penyelesaian deposit dengan potongan, validasi kontrak aktif/batas potongan/dobel, notifikasi), `LateFeeTest` (denda tetap & persentase, masa tenggang, sekali terapkan, command `fees:apply`, konfigurasi properti), `MaintenanceTicketTest` (lapor kerusakan + foto, isolasi penghuni, tinjau/selesaikan/tolak, izin staf), `AnnouncementTest` (pengumuman per properti, penerima aktif, portal & dashboard, izin), `ImportTest` (impor unit/penghuni/kontrak/riwayat pembayaran dari CSV & XLSX, baris dilewati, template, khusus owner), `TwoFactorTest` (aktivasi 2FA + QR untuk owner & staf, login tantangan TOTP, anti-replay, kode pemulihan sekali pakai, nonaktifkan & buat ulang kode, penghuni ditolak), `ActivityLogTest` (halaman log aktivitas khusus owner, filter pengguna/aksi/properti/tanggal/kata kunci, paginasi), `AvailabilityCalendarTest` (timeline kontrak/booking/perawatan, clipping bulan, filter & penugasan staf), `DocumentPdfTest` (PDF tagihan & kontrak untuk pengelola/penghuni, kontrol akses), `MultiTenantTest` (pendaftaran organisasi + trial, isolasi data lintas organisasi, batas paket, middleware langganan kedaluwarsa, admin platform), `SeoArticleTest` (artikel publik, Markdown + JSON-LD, sitemap, CRUD artikel + sampul), `InstallmentTest` (rencana cicilan, pembagian nominal tepat, pembayaran cicilan dari portal, alokasi pembayaran manual, hapus rencana, denda ke cicilan terakhir, izin), `ReconciliationTest` (impor mutasi & duplikat, cocok otomatis, ambigu + saran, verifikasi bukti pending, cicilan, coba ulang/abaikan, template & izin), `SessionManagementTest` (label perangkat, daftar sesi tanpa ID mentah, keluarkan sesi lain, proteksi sesi saat ini/pengguna lain, password mengeluarkan sesi lain, driver non-database), `PublicSiteTest` (termasuk PWA, halaman legal, peta, halaman error kustom, tema email), halaman publik & booking, panel manager, autentikasi & portal penghuni.

**E2E (Playwright):** 10 skenario di `tests/e2e/herakos.spec.ts` dan `tests/e2e/mobile-pwa-notifications.spec.ts` — website publik, halaman booking DP + QRIS dinamis, alur owner, pembatasan staf operasional, portal penghuni, reset kata sandi, **mobile tanpa overflow** (publik, owner, portal), **PWA (manifest, service worker, fallback offline)**, dan **notifikasi in-app dari pesan publik**. Playwright otomatis menjalankan `php artisan serve` di `http://127.0.0.1:8000` (atau memakai server yang sudah berjalan; bisa diarahkan lewat `E2E_BASE_URL`). Di CI, Chromium dipasang otomatis.

**CI:** `.github/workflows/ci.yml` menjalankan build aset, `tsc --noEmit`, PHPUnit, `pint --test`, dan Playwright pada setiap push/PR ke `main`.

## Ekspor Laporan

- **CSV** — delimiter `;` dengan BOM UTF-8 agar langsung terbuka rapi di Excel berbahasa Indonesia.
- **Excel (`.xlsx`)** — dibuat native (Office Open XML) dengan judul & header tebal, siap dibuka di Excel/LibreOffice/Google Sheets.
- **PDF** — dirender server-side memakai Dompdf (A4, tabel rapi, siap cetak/arsip).
- Tersedia untuk bagian **Ringkasan Keuangan** (termasuk arus kas bulanan, pemasukan per metode + porsi, pengeluaran per kategori, umur tunggakan), **Pemasukan**, **Pengeluaran**, **Piutang**, serta **Hunian & Booking**.
- Tombol **Cetak** tetap tersedia untuk mencetak halaman laporan langsung dari browser.

## Struktur Proyek

```
app/
  Console/Commands/          bookings:expire, invoices:generate, fees:apply, reminders:send,
                             webpush:vapid, platform:admin
  Http/Controllers/Public/   Home, Property, Booking, Inquiry (Blade)
  Http/Controllers/Auth/     Login (+ tantangan 2FA), Invitation, PasswordReset, Profile (+ 2FA owner)
  Http/Controllers/Manager/  Dashboard, Property, Unit, Tenant, Tenancy, Booking,
                             Invoice, Payment, Expense, Report, Staff, Setting, Qris
  Http/Controllers/Tenant/   Portal, Invoice
  Http/Controllers/          NotificationController (in-app), PushSubscriptionController (Web Push),
                             PaymentReceiptController (kuitansi PDF), DocumentController (PDF tagihan/kontrak)
  Http/Controllers/Manager/  + RenewalController (setujui/tolak perpanjangan),
                             MaintenanceTicketController, AnnouncementController, ImportController,
                             ReconciliationController, ActivityLogController, AvailabilityController,
                             SubscriptionController; InvoiceController (+ cicilan)
  Http/Controllers/Platform/ DashboardController (organisasi & langganan), SettingController,
                             ArticleController (CRUD artikel SEO)
  Http/Controllers/Public/   + ArticleController, PricingController
  Http/Controllers/Tenant/   + RenewalController (portal perpanjangan),
                             MaintenanceTicketController, AnnouncementController
  Jobs/                      SendWebPushNotification (antrean Web Push)
  Console/Commands/          GenerateVapidKeys (webpush:vapid)
  Models/                    User, Organization, Property, Unit, Tenant, Tenancy, TenancyRenewal,
                             Booking, Invoice, InvoiceInstallment, Payment, BankMutation, Article,
                             PropertyQris, PropertyUser, Invitation, PushSubscription,
                             MaintenanceTicket, Announcement, ...
  Notifications/             AppMailNotification, AppDatabaseNotification
  Services/                  QrisPayloadService, QrCodeRenderer, BookingService,
                             BillingService, LateFeeService, InstallmentService, PaymentService,
                             ReconciliationService, ReportService, ReportExportService,
                             RenewalService, ReceiptService, WebPushService, TwoFactorService,
                             SessionManagementService, SpreadsheetReader, ImportService,
                             DocumentPdfService, AccessService, InvitationService
  Support/                   Permissions, WhatsApp, helpers (wa_link, notify_email, notify_staff, notify_database)
database/
  migrations/                24 migrasi domain + tabel bawaan Laravel
  factories/                 Factory seluruh model (dipakai test)
  seeders/DatabaseSeeder.php Data demo + ilustrasi dibuat via GD
resources/
  views/                     app.blade.php (root Inertia), layouts/public, public/* (Blade),
                             public/legal/*, public/articles/*, public/pricing.blade.php,
                             errors/* (halaman error kustom), receipts/pdf.blade.php,
                             documents/invoice-pdf.blade.php, documents/tenancy-contract.blade.php,
                             reports/pdf.blade.php, mail/herakos.css (tema email)
  js/Pages/                  Auth (+ Register, TwoFactorChallenge), Manage/* (termasuk Maintenance,
                             Announcements, Import, Reconciliation, ActivityLogs, Availability,
                             Subscription, Invoices/Show + cicilan), Platform/* (organisasi, artikel,
                             pengaturan), Portal/* (termasuk Renewal, Maintenance, Announcements),
                             Notifications/* (dimuat lazy); Profile (+ 2FA & sesi login)
  js/Components/, js/Layouts.tsx, js/app.tsx, js/public.js
  js/lib/pwa.ts              Registrasi service worker + hook tombol "Pasang aplikasi"
  css/app.css                Tailwind CSS 4 + komponen `hk-*`
routes/                      web.php, auth.php, manager.php, tenant.php, platform.php, console.php
tests/
  Unit/, Feature/            PHPUnit (209 test)
  e2e/*.spec.ts              Playwright E2E (10 skenario: alur utama, mobile, PWA, notifikasi, admin platform)
playwright.config.ts         Konfigurasi Playwright (webServer `php artisan serve`)
.github/                     Workflow CI + CodeQL + Dependabot + template Issue/PR
docs/
  FITUR.md                   Dokumentasi fitur & aturan bisnis
  PANDUAN_PENGGUNAAN.md      Panduan pemakaian per peran
  DEPLOY_CPANEL.md           Panduan deploy shared hosting cPanel + checklist go-live
  screenshots/               Tangkapan layar aplikasi (data demo; desktop & mobile)
public/
  images/logo/               Logo Herakos (mark, lockup, OG image)
  images/pwa/                Screenshot wide/narrow untuk install prompt PWA
  sw.js                      Service worker (cache aset statis + halaman offline + notifikasi)
  offline.html               Halaman fallback saat offline
  site.webmanifest           Manifest PWA (ikon, shortcut, screenshot)
  build/                     Aset produksi hasil `npm run build`
CHANGELOG.md                 Riwayat rilis
CONTRIBUTING.md              Panduan kontribusi
```

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [`docs/FITUR.md`](docs/FITUR.md) | Detail fitur, alur status, aturan bisnis, matriks izin, keamanan, dan batasan |
| [`docs/PANDUAN_PENGGUNAAN.md`](docs/PANDUAN_PENGGUNAAN.md) | Panduan langkah demi langkah untuk owner, staf, penghuni, dan pengunjung |
| [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md) | Deploy shared hosting cPanel: PHP, MySQL, Cron, queue, storage, backup, checklist go-live |
| [`docs/screenshots/`](docs/screenshots) | Tangkapan layar seluruh halaman utama |
| [`CHANGELOG.md`](CHANGELOG.md) | Catatan perubahan per rilis (mulai v1.0.0) |
| [`CONTRIBUTING.md`](CONTRIBUTING.md) | Panduan kontribusi & standar kode |

## Deployment

Panduan lengkap untuk **shared hosting cPanel** (PHP 8.3+, MySQL, Cron, tanpa Node di server) ada di [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md). Ringkasnya:

1. Build aset di lokal: `npm run build` → folder `public/build` (sudah tersedia di repo).
2. Unggah proyek tanpa `node_modules`, lalu arahkan document root domain/subdomain ke folder `public/`.
3. Isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, kredensial MySQL, SMTP, `APP_URL`), jalankan `composer install --no-dev --optimize-autoloader`.
4. `php artisan key:generate --force`, `php artisan migrate --force`, `php artisan storage:link`, `php artisan webpush:vapid --write` (kunci Web Push, sekali saja), lalu `php artisan config:cache route:cache view:cache`.
5. Tambahkan satu Cron tiap menit: `php artisan schedule:run`.
6. Buat akun owner pertama (jangan jalankan `DatabaseSeeder` di produksi).

## Kontribusi

Kontribusi terbuka untuk perbaikan bug, dokumentasi, test, maupun fitur baru:

1. Fork repo dan buat branch baru (`feat/nama-fitur` atau `fix/nama-bug`).
2. Ikuti gaya kode yang ada: PHP mengikuti Laravel Pint (`vendor/bin/pint --format agent`), TypeScript mengikuti konvensi di `resources/js`.
3. Tambahkan/perbarui test untuk perubahan logika bisnis, lalu pastikan `php artisan test` dan `npm run test:e2e` hijau.
4. Jika mengubah frontend, jalankan `npm run build` dan sertakan hasil `public/build` bila relevan.
5. Perbarui dokumentasi & `CHANGELOG.md` bila perilaku/fitur berubah, lalu buka Pull Request dengan penjelasan perubahan, langkah uji, dan tangkapan layar bila ada perubahan UI.

Baca [`CONTRIBUTING.md`](CONTRIBUTING.md) untuk detail alur kontribusi dan standar kode. CI akan menjalankan seluruh pemeriksaan (build, type-check, PHPUnit, Pint, Playwright) pada setiap Pull Request.

## Keamanan

- Payload QRIS statis disimpan **terenkripsi** menggunakan `APP_KEY`. Jangan pernah mengganti `APP_KEY` setelah ada QRIS tersimpan tanpa rencana input ulang.
- Kunci privat VAPID (`VAPID_PRIVATE_KEY`) hanya disimpan di `.env` server dan tidak pernah dikirim ke frontend; backup `.env` dan jangan menggantinya tanpa alasan (langganan push lama menjadi tidak valid).
- Bukti pembayaran & kuitansi pengeluaran disimpan di disk privat (`storage/app/private`) dan hanya diakses lewat route terautentikasi dengan cek izin.
- Jangan menaruh `.env`, `storage/logs`, atau backup database di dalam `public_html`.
- Aktifkan HTTPS, `APP_DEBUG=false`, dan `APP_ENV=production` di produksi. Login dibatasi 10 percobaan/menit; form publik juga memiliki rate limit.
- Konfirmasi pembayaran QRIS selalu manual; verifikasi ulang nominal pada mutasi rekening/riwayat transaksi sebelum menekan **Verifikasi**.
- Menemukan celah keamanan? Laporkan secara privat ke pemilik repo (jangan buka Issue publik berisi detail eksploitasi).

## Lisensi

Herakos dirilis di bawah lisensi [MIT](LICENSE) © 2026 [herayafpm](https://github.com/herayafpm).
