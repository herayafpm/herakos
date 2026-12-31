# Changelog

Semua perubahan penting pada Herakos dicatat di berkas ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan proyek ini menggunakan [Semantic Versioning](https://semver.org/lang/id/).

## [1.7.0] - 2026-12-31

Rilis **SaaS Multi-Tenant & Konten SEO**: organisasi terisolasi dengan pendaftaran mandiri dan paket langganan, dashboard admin platform, halaman harga, serta modul artikel SEO (CRUD + halaman publik + sitemap/JSON-LD).

### Ditambahkan

- **SaaS multi-tenant**: migrasi `2026_12_31_000023_create_organizations_and_add_multi_tenant_columns` (tabel `organizations`; kolom `organization_id` pada `users`, `properties`, `bank_mutations`, `activity_logs`; `users.is_platform_admin`; backfill data lama ke organisasi default). Model `Organization` dengan paket **Starter** (Rp 99.000/bln, 2 properti/25 unit), **Pro** (Rp 249.000/bln, 10 properti/200 unit), **Bisnis** (Rp 499.000/bln, 50 properti/1.000 unit), status `trial/active/expired/suspended`, dan tanggal trial/langganan.
- **Isolasi organisasi**: `User::accessiblePropertyIds()`/`canAccessProperty()`/`hasPermissionOn()` dibatasi `organization_id`; staf & akun portal yang dibuat mewarisi organisasi owner; staf/penghuni/rekening/log aktivitas/mutasi bank/PDF/rekening bank tidak dapat diakses lintas organisasi; notifikasi staf mengikuti organisasi properti.
- **Pendaftaran mandiri & harga**: `/daftar` (`Auth\RegisterController` + halaman `Auth/Register`) membuat organisasi trial 14 hari + owner dan langsung login; halaman publik `/harga` (`PricingController` + `public/pricing.blade.php`) dengan paket, FAQ, dan JSON-LD Product/Offer; tautan di halaman masuk, navigasi & footer publik, dan sitemap.
- **Paket & batas pemakaian**: properti/unit melebihi batas paket ditolak saat membuat properti/unit maupun impor unit (pesan menyebut paket & batas).
- **Langganan owner**: `/manage/langganan` (`SubscriptionController` + halaman `Manage/Subscription/Index`) menampilkan status, sisa hari, pemakaian vs batas, pilihan paket (POST `/manage/langganan/pilih` mencatat permintaan), dan tombol konfirmasi WhatsApp. Middleware `org.active` mengarahkan owner organisasi kedaluwarsa/ditangguhkan ke halaman Langganan dan memberi 403 untuk staf; portal penghuni tetap dapat diakses.
- **Admin platform**: middleware `platform` + rute `routes/platform.php`; `/platform` (`Platform\DashboardController` + `Platform/Index`) menampilkan ringkasan & daftar organisasi, form kelola paket/status/tanggal/catatan/permintaan paket, dan aksi **Aktifkan 30 hari**; `/platform/pengaturan` memindahkan pengaturan identitas situs dari owner ke admin platform (owner hanya mengelola rekening bank); perintah artisan `platform:admin {email} {--name=} {--password=}`. Akun demo `platform@herakos.test` / `password`.
- **Konten SEO / artikel**: migrasi `2026_12_31_000024_create_articles_table`, model `Article`, CRUD admin platform (`Platform\ArticleController` + halaman `Platform/Articles/Index` & `Form`) dengan sampul, kategori, ringkasan, Markdown, meta title/description, jadwal terbit; halaman publik `/artikel` & `/artikel/{slug}` (`Public\ArticleController` + `public/articles/*`) dengan pencarian, filter kategori, artikel terkait, penghitung tampilan, Open Graph `article`, JSON-LD `BlogPosting` + `BreadcrumbList`, dan entri `sitemap.xml`; seeder menambahkan 4 artikel contoh + gambar sampul.
- **Screenshot** (total 56 berkas): `48-artikel`, `49-artikel-detail`, `50-harga`, `51-daftar`, `52-platform-organisasi`, `53-platform-artikel`, `54-langganan`, serta pembaruan `17-pengaturan`.
- **E2E** menjadi 10 skenario (menambah alur admin platform, artikel publik, harga, pendaftaran, langganan, dan pengaturan owner).

### Diubah

- Total test menjadi **209 test PHPUnit (2.775 assertion)**; `MultiTenantTest` (7 test) & `SeoArticleTest` (5 test) baru. E2E Playwright **10 skenario**.
- `PropertyFactory` mengisi `organization_id` organisasi default; `AccessService::logActivity()` mencatat `organization_id`; `BankMutation` & `ActivityLog` ter-scope organisasi; `DocumentPdfService` memilih owner sesuai organisasi kontrak.
- `/manage/pengaturan` tidak lagi mengubah identitas situs (dipindah ke `/platform/pengaturan`); test `ManagerCrudTest` disesuaikan.
- README, `docs/FITUR.md`, `docs/PANDUAN_PENGGUNAAN.md`, dan `docs/DEPLOY_CPANEL.md` diperbarui untuk SaaS, langganan, admin platform, artikel SEO, dan migrasi baru.

## [1.6.0] - 2026-12-31

Rilis "Migrasi & Keamanan": impor riwayat pembayaran/saldo awal, 2FA untuk staf, halaman Log Aktivitas, kalender ketersediaan unit, serta dokumen PDF tagihan & kontrak sewa.

### Ditambahkan

- **Impor riwayat pembayaran / saldo awal**: jenis impor baru `payments` (**Pembayaran / Saldo Awal**) di `/manage/impor` dengan template CSV & XLSX. Kolom wajib `properti`, `nomor_tagihan`, `tanggal_bayar`, `nominal`; opsional `metode` (`transfer`/`qris`/`tunai`), `status` (`verified` default / `pending`), `cicilan_ke` (untuk tagihan bercicilan; kosong = cicilan belum lunas pertama), `referensi`, `catatan`. Validasi: tagihan harus ada & milik properti, tidak dibatalkan/lunas, tidak punya pembayaran pending, nominal ≤ sisa tagihan/cicilan. Pembayaran `verified` langsung mengurangi sisa tagihan (status dihitung ulang), dicatat dengan catatan "Impor riwayat: ...", tanpa notifikasi. `ImportTest` bertambah menjadi 8 test.
- **2FA untuk staf**: `User::canUseTwoFactor()` (owner & staf); kartu 2FA di Profil, aktivasi QR, kode pemulihan, tantangan login `/masuk/dua-faktor`, dan nonaktifkan kini juga berlaku untuk staf. Penghuni portal tetap tidak memakai 2FA (403). `TwoFactorTest` bertambah menjadi 7 test (termasuk login tantangan staf).
- **Halaman Log Aktivitas** (`/manage/log-aktivitas`, khusus owner): `ActivityLogController` + halaman `Manage/ActivityLogs/Index` dengan filter pengguna, aksi (distinct), properti, rentang tanggal, dan kata kunci (deskripsi/aksi); paginasi 30 baris; detail perubahan JSON yang dapat dibuka; subjek, peran pengguna, dan IP. `ActivityLogTest` (3 test).
- **Kalender ketersediaan unit** (`/manage/kalender`): `AvailabilityController` + halaman `Manage/Availability/Index` menampilkan timeline bulanan per unit (kontrak aktif, booking pending/verifikasi/terkonfirmasi, perawatan, nonaktif) dengan pewarnaan hari, jumlah hari kosong, ringkasan unit, filter properti/bulan, navigasi bulan, dan tautan event ke kontrak/booking/unit. Staf dibatasi pada properti yang ditugaskan & izinnya. `AvailabilityCalendarTest` (3 test).
- **Dokumen PDF tagihan & kontrak sewa**: `DocumentPdfService` + `resources/views/documents/invoice-pdf.blade.php` + `documents/tenancy-contract.blade.php` + `DocumentController`. Rute pengelola: `GET /manage/tagihan/{invoice}/pdf` (izin keuangan) dan `GET /manage/kontrak/{tenancy}/pdf` (izin kontrak/penghuni/tagihan); rute penghuni: `GET /portal/tagihan/{invoice}/pdf` dan `GET /portal/kontrak/{tenancy}/pdf` (hanya milik sendiri). Tombol **Unduh PDF** di detail tagihan (pengelola & portal), **Kontrak PDF** di detail kontrak, dan **Unduh kontrak PDF** di dashboard portal. `DocumentPdfTest` (5 test).
- **E2E** memeriksa halaman Log Aktivitas, Kalender Ketersediaan, serta tautan PDF di dashboard portal & detail tagihan.
- **Screenshot** (total 49 berkas): `46-log-aktivitas`, `47-kalender-ketersediaan`, pembaruan `40-impor-data` (4 jenis data), `41-impor-hasil`, dan `18-portal` (tombol unduh kontrak PDF).

### Diubah

- Total test menjadi **197 test PHPUnit (2.491 assertion)**; E2E Playwright tetap 9 skenario.
- Kartu 2FA di Profil kini berlabel "owner & staf"; teks panduan login/keamanan disesuaikan.
- README, `docs/FITUR.md`, dan `docs/PANDUAN_PENGGUNAAN.md` diperbarui untuk semua fitur v1.6.0.

## [1.5.0] - 2026-12-31

Rilis yang menambahkan rencana cicilan tagihan, rekonsiliasi mutasi bank/QRIS, dan manajemen perangkat/sesi login.

### Ditambahkan

- **Rencana cicilan tagihan**: migrasi `2026_12_30_000021_create_invoice_installments_table` (tabel `invoice_installments` + `payments.installment_id`), model `InvoiceInstallment`, `InstallmentService` (buat rencana 2–12 cicilan bulanan dari sisa tagihan dengan pembagian tepat di cicilan terakhir; hapus rencana hanya bila belum ada pembayaran pending/terverifikasi), route `POST/DELETE /manage/tagihan/{invoice}/cicilan`, kartu **Rencana cicilan** + modal di detail tagihan pengelola, tabel cicilan + pemilihan cicilan di portal (`?cicilan={id}`), QRIS/transfer mengikuti sisa cicilan terpilih, pembayaran manual dialokasikan ke cicilan, riwayat pembayaran menampilkan **Cicilan ke-N**, notifikasi & audit log. Denda keterlambatan otomatis (`LateFeeService`) ditambahkan ke cicilan terakhir yang belum lunas. Test `InstallmentTest` (9 test).
- **Rekonsiliasi mutasi bank & QRIS**: migrasi `2026_12_30_000022_create_bank_mutations_table`, model `BankMutation`, `ReconciliationService`, halaman `/manage/rekonsiliasi` (menu **Rekonsiliasi**; owner atau staf dengan izin keuangan) dengan impor CSV/TXT/XLSX (template CSV & XLSX, kolom wajib `tanggal` & `nominal`, deteksi duplikat), pencocokan otomatis ke tagihan/cicilan dengan sisa yang sama persis: memverifikasi bukti pending yang cocok atau membuat pembayaran terverifikasi + notifikasi + audit log; skor kecocokan dari nomor tagihan/nama penghuni/unit/"cicilan ke-N" di keterangan; kandidat ambigu dibiarkan **Belum cocok** dengan saran tagihan; tombol **Cocokkan otomatis** per mutasi, **Cocokkan semua otomatis**, dan **Abaikan**. Test `ReconciliationTest` (6 test).
- **Perangkat & sesi login**: `SessionManagementService` + kartu **Perangkat & sesi login** di **Profil** (label browser/platform, IP, terakhir aktif, penanda **Sesi ini**), pengeluaran sesi perangkat lain satu per satu (`DELETE /profil/sesi/{device}`) atau semua sekaligus (`DELETE /profil/sesi`) tanpa pernah mengirim ID sesi mentah ke frontend (HMAC-SHA256), sesi saat ini & sesi pengguna lain dilindungi, dan perubahan kata sandi otomatis mengeluarkan semua sesi lain. Aktif pada `SESSION_DRIVER=database`. Test `SessionManagementTest` (5 test).
- **Data demo**: rencana cicilan 3x untuk tagihan bulan berjalan Budi Santoso dan dua mutasi bank contoh (satu dapat dicocokkan otomatis, satu ambigu dengan beberapa saran) di seeder.
- **Screenshot** (total 47 berkas): `43-manage-cicilan`, `44-manage-rekonsiliasi`, `45-profil-sesi`, serta pembaruan `20-portal-tagihan-bayar`.
- **E2E** memeriksa halaman rekonsiliasi, kartu sesi di Profil, dan tabel rencana cicilan di portal tagihan.

### Diubah

- Total test menjadi **184 test PHPUnit (2.113 assertion)**; E2E Playwright tetap 9 skenario.
- `PaymentService::submitInvoicePayment()`/`recordManualInvoicePayment()` menerima `installment_id`; `PaymentService::notifyInvoiceVerified()` kini publik agar dapat dipakai rekonsiliasi; `Portal\InvoiceController@show` menyertakan `installments`, `selected_installment_id`, `pay_amount`, `total_remaining`.
- README, `docs/FITUR.md`, `docs/PANDUAN_PENGGUNAAN.md`, dan `docs/DEPLOY_CPANEL.md` diperbarui untuk cicilan, rekonsiliasi, sesi login, dan migrasi baru.

## [1.4.0] - 2026-12-30

Rilis yang menambahkan impor data awal dari CSV/XLSX (Unit, Penghuni, Kontrak) dan verifikasi dua langkah (2FA) untuk akun owner.

### Ditambahkan

- **Impor data awal (khusus owner)**: halaman `/manage/impor` (menu **Impor Data**) untuk mengunggah **CSV/TXT atau XLSX** berisi **Unit**, **Penghuni**, atau **Kontrak**; unduhan **Template CSV** & **Template XLSX** per jenis data (`/manage/impor/template/{type}/{format}`). `SpreadsheetReader` membaca CSV (pemisah `;`, `,`, tab; BOM UTF-8) dan XLSX (sheet pertama; `sharedStrings`, `inlineStr`, sel numerik; serial tanggal Excel). `ImportService` memvalidasi tiap baris, melewati baris bermasalah dengan pesan per nomor baris, mendeteksi duplikat & bentrok kontrak aktif, membuat penghuni baru bila perlu, dan membuat tagihan pertama untuk kontrak aktif. Hasil impor ditampilkan (total/berhasil/dilewati + rincian maks. 100 baris gagal), audit log `data.imported`. Test `ImportTest` (7 test).
- **Verifikasi dua langkah (2FA) owner**: migrasi `2026_12_30_000020_add_two_factor_columns_to_users_table` (`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `two_factor_last_step`; rahasia & kode pemulihan terenkripsi). `TwoFactorService` (TOTP RFC 6238 HMAC-SHA1, 30 detik, 6 digit, toleransi ±1 langkah, anti-replay) + `QrCodeRenderer`. Aktivasi di **Profil** (QR + kunci manual + konfirmasi kode), 8 kode pemulihan sekali pakai (tampil sekali, dapat dibuat ulang dengan kata sandi), nonaktifkan dengan kata sandi + kode. Login owner dengan 2FA aktif diarahkan ke halaman tantangan `/masuk/dua-faktor` (`Auth/TwoFactorChallenge`; rate limit 6/menit) yang menerima kode TOTP atau kode pemulihan. Test `TwoFactorTest` (6 test).
- **Screenshot baru** (total 44 berkas): `39-profil-2fa`, `40-impor-data`, `41-impor-hasil`, `42-login-2fa`.
- **E2E** memeriksa halaman `/manage/impor` dan kartu 2FA di Profil.

### Diubah

- Total test menjadi **164 test PHPUnit (1.832 assertion)**; E2E Playwright tetap 9 skenario.
- `ReportExportService` mendapat metode publik `xlsxRows()` yang dipakai ulang untuk template impor XLSX.
- README, `docs/FITUR.md`, `docs/PANDUAN_PENGGUNAAN.md`, dan `docs/DEPLOY_CPANEL.md` diperbarui untuk impor data, 2FA owner, dan migrasi baru.

## [1.3.0] - 2026-12-30

Rilis yang melengkapi siklus check-out & perawatan properti: penyelesaian deposit, denda keterlambatan otomatis, laporan kerusakan dari portal, dan pengumuman per properti.

### Ditambahkan

- **Penyelesaian deposit & check-out**: migrasi `2026_12_30_000016_add_deposit_settlement_to_tenancies_table` (kolom `deposit_deduction_amount`, `deposit_refund_amount`, `deposit_note`, `deposit_settled_at`, `deposit_settled_by`), `BillingService::settleDeposit()` (transaksi terkunci, validasi kontrak harus berakhir, deposit > 0, potongan 0 s.d. deposit, tidak bisa ganda), rute `POST /manage/kontrak/{tenancy}/deposit`, kartu **Deposit & check-out** + modal di detail kontrak, audit log `tenancy.deposit_settled`, dan notifikasi email/in-app ke penghuni. Test `DepositSettlementTest` (6 test).
- **Denda keterlambatan otomatis**: migrasi `2026_12_30_000017_add_late_fee_fields_to_properties_and_invoices_table` (`properties.late_fee_type/late_fee_value/late_fee_grace_days`, `invoices.late_fee_amount/late_fee_applied_at`); konfigurasi **Denda keterlambatan** di form properti (tanpa denda / nominal tetap / persentase 0–100%, masa tenggang 0–90 hari); `LateFeeService` + command `fees:apply` (terjadwal harian 01:30) menerapkan denda **sekali** setelah jatuh tempo + tenggang, menambah total tagihan, mencatat audit log, dan memberi tahu penghuni; rincian biaya sewa + denda tampil di detail tagihan pengelola & portal. Test `LateFeeTest` (7 test).
- **Laporan kerusakan dari portal**: migrasi `2026_12_30_000018_create_maintenance_tickets_table`, model `MaintenanceTicket` (status `open`, `in_progress`, `resolved`, `rejected`), izin baru `maintenance.manage` (preset Operasional & Admin Properti), halaman penghuni `/portal/laporan` (form judul/deskripsi/foto opsional + riwayat), halaman pengelola `/manage/laporan-kerusakan` (ringkasan, filter, modal **Tinjau**; alasan wajib bila ditolak), notifikasi ke staf saat laporan baru & ke penghuni saat status berubah, audit log. Test `MaintenanceTicketTest` (4 test).
- **Pengumuman per properti**: migrasi `2026_12_30_000019_create_announcements_table`, model `Announcement`, halaman pengelola `/manage/pengumuman` (kirim + riwayat + hapus) dan portal `/portal/pengumuman` + kartu 3 pengumuman terbaru di dashboard portal; notifikasi ke seluruh penghuni dengan kontrak aktif di properti tersebut (kategori `general`), audit log. Test `AnnouncementTest` (3 test).
- **Kategori push baru** `general` (**Pengumuman & informasi properti**) di Profil; dipakai untuk pengumuman, laporan kerusakan, dan perubahan statusnya.
- **Data demo**: properti Kos Melati Jaya & Griya Asri Kontrakan kini memiliki pengaturan denda; seeder menambahkan kontrak berakhir milik Rizky Maulana (deposit belum diselesaikan), 2 laporan kerusakan contoh, dan 2 pengumuman contoh.
- **Screenshot baru** (total 40 berkas): `33-manage-laporan-kerusakan`, `34-portal-lapor-kerusakan`, `35-manage-pengumuman`, `36-portal-pengumuman`, `37-kontrak-deposit`, `38-tagihan-denda`, serta pembaruan `18-portal`.

### Diubah

- Total test menjadi **151 test PHPUnit (1.597 assertion)**; E2E Playwright tetap 9 skenario dan kini memeriksa halaman laporan kerusakan, pengumuman, serta portalnya.
- `Invoice::baseAmount()`/`hasLateFee()` dan `Property::hasLateFee()`/`lateFeeLabel()` ditambahkan; `PortalController@dashboard` menyertakan `announcements`; `PortalController@payments`/invoice controller menyertakan field denda.
- README, `docs/FITUR.md`, `docs/PANDUAN_PENGGUNAAN.md`, dan `docs/DEPLOY_CPANEL.md` diperbarui untuk fitur v1.3.0 dan command `fees:apply`.

## [1.2.0] - 2026-12-30

Rilis yang menambahkan perpanjangan sewa online, kuitansi PDF, preferensi & manajemen perangkat notifikasi, halaman legal, halaman error kustom, tema email, dan penguatan kualitas.

### Ditambahkan

- **Perpanjangan sewa online**: halaman portal `/portal/perpanjangan` (menu **Perpanjangan**) untuk mengajukan perpanjangan 1–24 siklus; pengelola menyetujui/menolak di kartu **Pengajuan perpanjangan sewa** pada menu Kontrak (`/manage/kontrak`). Persetujuan memperpanjang `end_date`, membuat tagihan setiap periode baru, memeriksa bentrok unit terhadap booking/kontrak lain, dan mengirim notifikasi; penolakan menyertakan alasan. Tabel `tenancy_renewals`, model `TenancyRenewal`, service `RenewalService`, controller manager & tenant. Test `RenewalTest` (6 test).
- **Kuitansi pembayaran PDF**: `ReceiptService` + `resources/views/receipts/pdf.blade.php` + `PaymentReceiptController`; rute `GET /manage/pembayaran/{payment}/kuitansi` dan `GET /portal/pembayaran/{payment}/kuitansi` (hanya pembayaran `verified`, akses dibatasi pemilik/pengelola properti). Nomor `KW-YYYYMMDD-#####`, nominal, **terbilang rupiah** (helper `terbilang()`), tombol **Kuitansi** di detail tagihan manager, detail tagihan portal, dan riwayat pembayaran portal. Test `PaymentReceiptTest` (5 test).
- **Preferensi notifikasi push**: kolom `users.notification_preferences` (JSON) + kategori di **Profil** (Booking & perpanjangan sewa, Pembayaran & verifikasi, Tagihan & pengingat, Pesan & prospek, Akun & keamanan); preferensi hanya membatasi Web Push, notifikasi in-app & email tetap tercatat. `PUT /profil/notifikasi`.
- **Kelola perangkat & notifikasi uji**: kartu **Notifikasi Web Push** di `/notifikasi` (status VAPID, daftar perangkat + hapus milik sendiri via `DELETE /notifikasi/push/perangkat/{device}`, tombol **Kirim notifikasi uji** via `POST /notifikasi/push/uji` rate limit 5/menit). Shared props notifikasi kini memuat kategori & konfigurasi push.
- **Web Push via antrean**: job `SendWebPushNotification` (`afterCommit`, satu percobaan) dipanggil dari `notify_database()`; `notify_email()`/`notify_staff()`/`notify_database()` menerima parameter kategori; `WebPushService::sendToUser()` menghormati preferensi kategori pengguna. Test `NotificationPreferencesTest` (6 test).
- **Halaman legal**: `/kebijakan-privasi` & `/syarat-ketentuan` (Blade, tertaut di footer serta teks persetujuan form pertanyaan & modal booking).
- **Halaman error kustom**: 403/404/419/429/500/503 bergaya Herakos (`resources/views/errors/*`).
- **Peta Google Maps embed** di detail properti bila latitude/longitude tersedia.
- **Tema email bermerek Herakos**: `resources/views/mail/herakos.css` (tombol/aksen emerald, latar `#f0fdfa`) + konfigurasi `mail.markdown.theme = herakos`.
- **CI & keamanan rantai pasok**: `.github/dependabot.yml` (Composer, npm, GitHub Actions) dan workflow **CodeQL** (JavaScript/TypeScript, `security-extended`).
- **Test CRUD manager**: `ManagerCrudTest` (6 test) untuk properti, unit, penghuni, staf & penugasan/undangan, pengaturan situs & rekening, serta prospek. Total **131 test PHPUnit (1.422 assertion)** & **9 E2E Playwright**.
- Screenshot baru: perpanjangan portal & pengelola, preferensi notifikasi di profil, halaman notifikasi dengan kartu Web Push, kebijakan privasi, dan halaman 404 (total 34 berkas di `docs/screenshots/`).

### Diperbaiki

- Header dashboard/portal kini menampilkan label **Notifikasi** pada halaman `/notifikasi` (sebelumnya fallback ke "Profil").
- Data `payments` portal (`PortalController@payments`) kini menyertakan field `status` sehingga tautan kuitansi dapat ditampilkan hanya untuk pembayaran terverifikasi.

## [1.1.0] - 2026-12-30

Rilis yang menambahkan notifikasi in-app & Web Push, PWA lengkap, dan perbaikan tampilan mobile.

### Ditambahkan

- **Notifikasi in-app**: lonceng dengan badge belum dibaca di header dashboard & portal, dropdown notifikasi terbaru, halaman `/notifikasi` (paginasi), tandai satu/semua dibaca, tautan langsung ke data terkait, polling `/notifikasi/terbaru` tiap 45 detik. Notifikasi otomatis untuk booking baru, bukti DP/pembayaran menunggu verifikasi, pesan/prospek baru (sesuai izin per properti), serta hasil verifikasi/penolakan, tagihan baru, kontrak berakhir, undangan, dan reset kata sandi.
- **Notifikasi browser & Web Push (VAPID)**: tombol **Aktifkan notifikasi (termasuk saat app tertutup)** meminta izin Notification API lalu berlangganan `PushManager` (`POST /notifikasi/push/langganan`, tabel `push_subscriptions`, `DELETE` + tombol **Matikan push**). Server mengirim Web Push via `minishlink/web-push ^11` (VAPID ES256, `aes128gcm`) sehingga notifikasi sistem tetap masuk walau PWA tertutup; service worker menangani event `push` + `notificationclick`; langganan kedaluwarsa (HTTP 404/410) dihapus otomatis. Tanpa VAPID, notifikasi browser memakai fallback polling 45 detik saat aplikasi terbuka.
- **Perintah `php artisan webpush:vapid {--write} {--force}`**: membuat pasangan kunci VAPID dan (opsional) menuliskannya ke `.env`; `.env.example` memuat placeholder `VAPID_SUBJECT`, `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`.
- **PWA lengkap**: service worker `/sw.js` versi `v1.1.0` (precache halaman offline + cache aset statis, stale-while-revalidate foto `/storage/`, network-first navigasi dengan fallback `/offline.html`, tidak meng-cache halaman terautentikasi/Inertia, handler `push` & `notificationclick`), halaman `/offline.html`, manifest diperkaya (`id`, `display_override`, shortcut, screenshot wide 1280×720 & narrow 720×1280), tombol **Pasang aplikasi** (`beforeinstallprompt`) di website publik dan dashboard/portal.
- **Pengujian**: `NotificationCenterTest` (4 test), `WebPushTest` (6 test: command VAPID, langganan per perangkat & perpindahan akun, shared props kunci publik, pengiriman payload via PSR-18 client palsu, pembersihan langganan 410, fallback tanpa VAPID), validasi PWA di `PublicSiteTest`, dan 5 skenario E2E baru (`tests/e2e/mobile-pwa-notifications.spec.ts`: mobile tanpa overflow di publik/owner/portal, PWA service worker + offline, notifikasi dari pesan publik). Total **104 test PHPUnit (1.158 assertion)** & **9 E2E Playwright**.
- Screenshot baru: notifikasi, halaman notifikasi, mobile dashboard/tagihan/portal, halaman offline (total 29 berkas di `docs/screenshots/`).

### Diperbaiki

- **Overflow horizontal di mobile**: baris booking/pembayaran terbaru di dashboard kini memakai `min-w-0 flex-1`, kartu laporan (`Rincian pemasukan/pengeluaran`) dan kolom dashboard/portal memakai `min-w-0` sehingga layout viewport tidak melebar di ponsel (390px).
- Tombol menu mobile di dashboard/portal diberi `aria-label="Buka menu navigasi"`.

## [1.0.0] - 2026-12-30

Rilis publik pertama **Herakos** — aplikasi manajemen kos & kontrakan multi-properti.

### Ditambahkan

- **Website publik** (Blade + Tailwind CSS 4 + Alpine.js): beranda dengan pencarian, katalog properti dengan filter, detail properti (galeri, fasilitas, unit, rekening, WhatsApp `wa.me`, peta, form minat), sitemap, robots.txt, meta/OG, favicon, dan web manifest.
- **Booking online tanpa akun**: hold slot sementara, perhitungan DP (nominal tetap/persentase), anti-overbooking dengan transaksi terkunci, pembayaran DP via QRIS dinamis atau transfer bank, verifikasi manual staf, kedaluwarsa otomatis, dan konversi check-in menjadi kontrak + tagihan pertama.
- **QRIS nominal dinamis** per properti: impor payload statis (tempel atau baca gambar dengan `jsqr`), validasi TLV + CRC16, penyimpanan terenkripsi, pembuatan payload dinamis (`01=12`, tag `54`, hapus `55–57`, CRC baru), preview nominal, dan konfirmasi pembayaran manual.
- **Pembayaran**: transfer manual dengan bukti privat, pencatatan pembayaran manual, verifikasi/penolakan dengan alasan, serta pengingat tagihan via tautan WhatsApp (`wa.me`) dari halaman tagihan.
- **Multi-staf per properti**: preset Admin Properti, Operasional, dan Keuangan dengan izin granular; fitur khusus owner (staf, rekening, QRIS, pengaturan situs, pembuatan/penghapusan properti, audit staf).
- **Properti, unit, penghuni, kontrak**: CRUD lengkap, foto & fasilitas, status operasional unit, undangan portal penghuni, pengakhiran kontrak yang membatalkan tagihan masa depan.
- **Tagihan otomatis & pengingat**: generator idempoten (H-7 bulanan, H-30 tahunan), reminder H-3/H/overdue tiap 7 hari, scheduler (`bookings:expire`, `invoices:generate`, `reminders:send`, `queue:work`).
- **Pengeluaran & laporan berbasis kas**: kategori pengeluaran, laporan pemasukan, pengeluaran, laba-rugi kas, arus kas bulanan, pemasukan per metode, piutang & umur tunggakan, hunian, booking, audit staf; ekspor **CSV, Excel (.xlsx), dan PDF** serta tampilan cetak.
- **Portal penghuni**: ringkasan kontrak & tagihan, detail tagihan dengan QRIS/transfer, unggah bukti pembayaran, riwayat pembayaran.
- **Autentikasi**: login/logout, undangan aktivasi akun (7 hari), profil, dan **reset kata sandi mandiri** melalui tautan email (berlaku 60 menit, sekali pakai).
- **Dokumentasi open source**: `README.md` bergaya open source, `docs/FITUR.md`, `docs/PANDUAN_PENGGUNAAN.md`, `docs/DEPLOY_CPANEL.md`, `CONTRIBUTING.md`, 23 tangkapan layar di `docs/screenshots/`, issue/PR template, dan CI GitHub Actions.
- **Pengujian**: 93 test PHPUnit (1.013+ assertion), 6 skenario E2E Playwright, type-check TypeScript, dan Laravel Pint.

### Diperbaiki

- **Layout Inertia v3**: halaman login/dashboard/portal blank karena layout resolver ditulis sebagai fungsi deklarasi (memiliki `prototype`); diubah menjadi arrow function.
- **Portal penghuni**: field `status` pembayaran kini dikirim ke frontend sehingga kartu bukti ditolak dan tombol unggah ulang tampil.
- **Preview QRIS owner**: input nominal memakai `min=1, step=1000` sehingga nilai default 1.000.000 ditolak validasi HTML; diubah menjadi `step=1` agar semua nominal bulat valid.
- **Tipe TypeScript** (`tsc --noEmit`) dibersihkan (`vite/client`, tipe `Props` kontrak, `PaymentRow` portal).
- **Code splitting**: halaman Inertia dimuat lazy sehingga bundle utama turun dari ±704 kB menjadi ±382 kB.
- **Kompatibilitas CI Linux**: `config/inertia.php` diarahkan ke `resources/js/Pages` agar `assertInertia()->component(...)` menemukan komponen halaman pada filesystem case-sensitive.

### Keamanan

- Payload QRIS statis disimpan terenkripsi (`APP_KEY`) dan tidak pernah dikirim ke pengguna non-owner.
- Bukti pembayaran dan kuitansi pengeluaran disimpan di disk privat (`storage/app/private`).
- Rate limit login, undangan, reset kata sandi, dan form publik.
- Token reset kata sandi & undangan disimpan aman dengan masa berlaku terbatas.

### Catatan Rilis

- Repositori: <https://github.com/herayafpm/herakos>
- Lisensi: [MIT](LICENSE)
- Panduan deploy: [`docs/DEPLOY_CPANEL.md`](docs/DEPLOY_CPANEL.md)
- Sebelum go-live: lakukan uji scan QRIS dinamis dengan dompet/bank nyata, ganti data demo, dan gunakan kredensial produksi.
