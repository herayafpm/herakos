# Dokumentasi Fitur Herakos

Dokumen ini menjelaskan **apa saja yang bisa dilakukan Herakos**, bagaimana aturan bisnisnya bekerja, serta batasan yang perlu diketahui. Untuk langkah pemakaian sehari-hari per peran, lihat [`PANDUAN_PENGGUNAAN.md`](PANDUAN_PENGGUNAAN.md).

## 1. Peta Peran

| Peran | Masuk ke | Cakupan |
| --- | --- | --- |
| **Pengunjung** | Website publik (`/`) | Mencari properti, mengirim pertanyaan, membuat booking online tanpa akun, membayar DP, membatalkan booking |
| **Penghuni** (`tenant`) | Portal (`/portal`) | Melihat kontrak, tagihan, riwayat pembayaran, dan membayar tagihannya sendiri |
| **Staf** (`staff`) | Dashboard (`/manage`) | Mengelola properti yang ditugaskan sesuai preset/izin granular |
| **Owner / Manager** (`manager`) | Dashboard (`/manage`) | Akses penuh semua properti + fitur khusus owner |

Login tunggal di `/masuk`; setelah berhasil, pengguna diarahkan otomatis ke `/manage` (owner & staf) atau `/portal` (penghuni). Akun nonaktif (`is_active = false`) ditolak dengan 403.

## 2. Website Publik

Dirender server dengan Blade + Tailwind CSS + Alpine.js sehingga ramah mesin pencari.

| Halaman | Path | Isi |
| --- | --- | --- |
| Beranda | `/` | Hero + pencarian (kata kunci, jenis, kota), statistik properti, properti unggulan, keunggulan, langkah menyewa, CTA WhatsApp |
| Cari properti | `/properti` | Filter `q`, `type` (`kos`/`kontrakan`/`campuran`), `city`, `max_price`; paginasi 9 per halaman; hanya properti berstatus **publish** |
| Detail properti | `/properti/{slug}` | Galeri foto, tentang properti, fasilitas, daftar unit + status ketersediaan & tombol booking, info DP, form "Tanya / ingin survei", rekening resmi aktif, tombol WhatsApp & peta |
| Form minat | `POST /tanya` | Menyimpan prospek (`inquiries`) + honeypot anti-bot + rate limit 10/menit |
| Booking publik | `GET /booking/{token}` | Status booking, rincian biaya, hitung mundur hold, QRIS dinamis / rekening transfer, form kirim bukti DP, tombol batal |
| Kirim bukti DP | `POST /booking/{token}/bayar` | Rate limit 10/menit; membuat `payments` pending, booking → `waiting_verification` |
| Batalkan booking | `POST /booking/{token}/batal` | Hanya saat `pending_payment`; slot dilepas |
| Sitemap & robots | `/sitemap.xml`, `/robots.txt` | Sitemap memuat beranda, katalog, dan detail properti publish; robots melarang `/manage`, `/portal`, `/booking/` |

**SEO & berbagi tautan:** meta title/description dinamis, canonical, Open Graph (`og:image` memakai cover properti; jika tidak ada memakai `public/images/logo/herakos-og.png`), Twitter Card, `theme-color`, favicon, apple touch icon, dan `site.webmanifest`.

**WhatsApp:** hanya tautan `wa.me` (helper `wa_link()` menormalkan `08xx`/`8xx`/`62xx` → `62xx`). Tidak ada API/gateway WhatsApp; tombol membuka chat dengan template pesan yang sudah terisi.

- **Halaman legal:** `/kebijakan-privasi` dan `/syarat-ketentuan` (ditautkan di footer serta teks persetujuan pada form minat & modal booking) menjelaskan data yang dikumpulkan, penyimpanan, hak penghuni, aturan booking/DP/pembayaran, perpanjangan, dan pembatalan.
- **Peta & kontak:** tombol **Tanya via WhatsApp**, tombol **Lihat peta**, serta **embed Google Maps** (`https://www.google.com/maps?q=lat,lng&output=embed`, `loading="lazy"`) di sidebar detail properti bila koordinat diisi.
- **Halaman error kustom:** 403, 404, 419, 429, 500, 503 bergaya Herakos (logo, tautan beranda & masuk) melalui `resources/views/errors/*`.
- **Tema email:** notifikasi email memakai tema markdown kustom `resources/views/mail/herakos.css` (tombol & aksen emerald `#047857`/`#059669`, latar `#f0fdfa`, header/footer nama situs).

> Tangkapan layar: [`01-beranda.jpg`](screenshots/01-beranda.jpg), [`02-cari-properti.jpg`](screenshots/02-cari-properti.jpg), [`03-detail-properti.jpg`](screenshots/03-detail-properti.jpg), [`03b-detail-unit.jpg`](screenshots/03b-detail-unit.jpg), [`05-masuk.jpg`](screenshots/05-masuk.jpg), [`05b-lupa-sandi.jpg`](screenshots/05b-lupa-sandi.jpg), [`06-beranda-mobile.jpg`](screenshots/06-beranda-mobile.jpg).

## 2A. Artikel SEO & Halaman Harga

- **Artikel** (`/artikel`, `/artikel/{slug}`): daftar artikel terbit (paginasi 9, filter kategori, pencarian judul/ringkasan/isi), halaman detail dengan isi Markdown dirender aman (`Str::markdown`, HTML distrip), cover, kategori, tanggal terbit, penulis, estimasi waktu baca, jumlah tampilan (bertambah saat detail dibuka), artikel terkait, dan CTA ke pendaftaran.
- **SEO**: judul & meta description khusus per artikel (`meta_title`, `meta_description`, fallback ke judul/ringkasan), canonical, Open Graph `article` + `article:published_time`/`article:section`, Twitter Card, JSON-LD **BlogPosting** dan **BreadcrumbList**, breadcrumb visual, serta entri artikel terbit di `sitemap.xml` bersama `/artikel`, `/harga`, dan halaman legal. Draf/terjadwal (`is_published=false` atau `published_at > sekarang`) → 404 dan tidak masuk sitemap.
- **Pengelolaan artikel** (khusus admin platform, `/platform/artikel`): buat/edit/hapus artikel dengan judul, slug otomatis (bisa diubah), kategori, ringkasan, isi Markdown, meta title/description, sampul (JPG/PNG/WEBP maks. 4 MB, disimpan di `storage/app/public/articles`), centang terbit, dan tanggal/jam terbit. Menghapus/mengganti sampul akan menghapus berkas lama.
- **Harga & pendaftaran**: `/harga` menampilkan paket Starter/Pro/Bisnis, FAQ, dan JSON-LD Product/Offer; `/daftar` membuat organisasi + owner baru (lihat Bagian 17A).

> Tangkapan layar: [`48-artikel.jpg`](screenshots/48-artikel.jpg), [`49-artikel-detail.jpg`](screenshots/49-artikel-detail.jpg), [`50-harga.jpg`](screenshots/50-harga.jpg), [`53-platform-artikel.jpg`](screenshots/53-platform-artikel.jpg).

## 3. Booking Online dengan DP

Booking dapat dilakukan **tanpa akun**. Alur lengkapnya:

```mermaid
flowchart LR
    A[Pilih unit & tanggal] --> B[pending_payment<br/>slot di-hold]
    B -->|kirim bukti DP| C[waiting_verification]
    B -->|lewat expires_at| E[expired]
    B -->|dibatalkan tamu/staf| X[cancelled]
    C -->|staf verifikasi| D[confirmed]
    C -->|staf tolak| R[rejected]
    D -->|check-in: start_date <= hari ini| V[converted<br/>kontrak + tagihan pertama]
    D -->|dibatalkan staf| X
```

**Aturan utama:**

- Tamu memilih unit, tanggal mulai, dan durasi dalam satuan siklus sewa unit (bulanan/tahunan, tanpa prorata).
- Total sewa = harga per siklus × durasi. **DP** = nominal tetap (`fixed`) atau persentase (`percent`) dari harga sewa periode pertama, maksimal sebesar sewa periode pertama.
- Selama `pending_payment`, slot ditahan sampai `expires_at` (default 60 menit; dapat diatur per properti, 5–10.080 menit). Command `bookings:expire` (tiap 5 menit) mengubah hold yang lewat waktu menjadi `expired`.
- Setelah tamu mengirim bukti DP, status menjadi `waiting_verification` dan hold tidak lagi kedaluwarsa otomatis sampai staf memutuskan.
- Verifikasi DP dapat dilakukan staf dengan izin `bookings.verify` **atau** `payments.verify`:
  - **Verifikasi** → booking `confirmed`.
  - **Tolak** dengan alasan → booking `rejected`, slot dilepas, tamu dapat melihat alasan di halaman booking.
- **Konversi / check-in** hanya untuk booking `confirmed` dengan `start_date <= hari ini`. Sistem membuat/menautkan data penghuni berdasarkan email, membuat kontrak (`tenancies.booking_id` unik), membuat tagihan pertama (sewa satu periode), mengalokasikan pembayaran DP terverifikasi ke tagihan tersebut (`payments.invoice_id`), lalu menandai booking `converted`. Tagihan periode berikutnya dibuat oleh scheduler.
- **Anti-overbooking:** ketersediaan unit diperiksa terhadap kontrak aktif dan booking berstatus `pending_payment` (belum kedaluwarsa), `waiting_verification`, dan `confirmed` di dalam transaksi database dengan `lockForUpdate` pada unit. Kontrak aktif tanpa `end_date` memblokir semua tanggal mulai setelah `start_date` kontrak.
- Unit berstatus operasional `maintenance`/`inactive`, properti yang tidak publish, atau properti dengan `booking_enabled = false` tidak dapat dibooking.

Status booking: `pending_payment`, `waiting_verification`, `confirmed`, `rejected`, `expired`, `cancelled`, `converted`.

> Tangkapan layar: [`04-booking-dp.jpg`](screenshots/04-booking-dp.jpg).

## 4. Pembayaran

### 4.1 Transfer bank manual
- Tamu/penghuni mentransfer ke rekening resmi properti lalu mengunggah bukti (JPG/PNG/PDF, maks. 5 MB).
- Bukti disimpan di disk **privat** (`storage/app/private/payment-proofs`) dan hanya dapat dilihat pengguna berizin melalui route terautentikasi.
- Staf memeriksa bukti dan menekan **Verifikasi** atau **Tolak** (dengan alasan).

### 4.2 QRIS nominal dinamis
Setiap properti dapat memiliki **satu QRIS statis merchant** yang dikelola owner di menu **QRIS**.

```mermaid
flowchart LR
    S[QRIS statis merchant<br/>payload TLV] -->|validasi struktur + CRC16| E[Disimpan terenkripsi<br/>APP_KEY]
    E -->|tagihan / DP| G[Generate payload dinamis<br/>01=12, tag 54 nominal,<br/>hapus 55-57, CRC baru]
    G --> R[Render QR SVG]
    R --> B[Pembayar scan & bayar<br/>nominal otomatis terisi]
    B --> U[Unggah bukti<br/>payments = pending]
    U --> V[Staf verifikasi manual]
```

- Owner dapat **menempel payload** QRIS atau **mengunggah gambar QRIS** (dibaca di browser memakai `jsqr` lewat canvas).
- Sebelum disimpan server memvalidasi TLV root, tag wajib (`00`, `52`, `53 = 360`, `58`, `59`, `60`, `63`), dan CRC16-CCITT-FALSE (4 hex uppercase). Spasi di dalam nilai TLV (mis. nama merchant "Kos Melati Jaya") dipertahankan.
- Payload statis disimpan terenkripsi (cast `encrypted`) dan **tidak pernah dikirim ke frontend, log, atau non-owner**. Halaman QRIS owner hanya menampilkan merchant, kota, NMID, dan status validasi.
- Saat pembayaran, `QrisPayloadService::generateDynamic()` membuat payload dinamis: tag `01` di-set `12`, tag `55–57` dihapus, tag `54` diisi nominal bulat rupiah, tag root diurutkan, lalu CRC tag `63` dihitung ulang. Nominal QRIS = **DP booking** atau **sisa tagihan**.
- Menu QRIS menyediakan **Preview** nominal untuk menguji hasil sebelum dipakai (hanya mengembalikan nominal, POI, CRC, dan gambar data-URI SVG).
- QRIS dapat diaktifkan/nonaktifkan per properti. Jika QRIS tidak aktif/tidak ada, metode QRIS tidak muncul dan pembayar memakai transfer bank.
- **Konfirmasi tetap manual:** tidak ada webhook/settlement otomatis. Staf wajib mencocokkan bukti dengan mutasi rekening/riwayat transaksi sebelum verifikasi.
- **Batasan:** kompatibilitas modifikasi payload bergantung pada penerbit/dompet. Gunakan QRIS milik merchant sendiri dan **uji scan nyata** dengan nominal kecil sebelum go-live. Preview di halaman owner cocok untuk uji tersebut.

### 4.3 Pembayaran tunai / manual
Staf dengan izin `payments.record` dapat mencatat pembayaran langsung terverifikasi (metode `cash`/`transfer`/`qris`) dari halaman detail tagihan, termasuk mengunggah bukti opsional.

### 4.4 Aturan status pembayaran & tagihan
- `payments.status`: `pending`, `verified`, `rejected`; `payments.method`: `qris`, `transfer`, `cash`.
- Tagihan hanya boleh memiliki **satu pembayaran pending** pada satu waktu.
- Penghuni hanya dapat mengirim bukti sebesar **sisa tagihan**; kelebihan/kekurangan ditolak atau menunggu verifikasi staf.
- `invoices.status`: `unpaid`, `partial`, `paid`, `cancelled`. **Terlambat** adalah status turunan: `due_date < hari ini` dan status `unpaid`/`partial`.
- `paid_amount` tagihan = total pembayaran `verified` yang terhubung ke invoice. Verifikasi/pending pembayaran booking yang sedang `waiting_verification` otomatis mengubah status booking.
- Pembayaran yang ditolak menampilkan alasan penolakan di portal/halaman booking; pengguna dapat mengunggah bukti baru.

### 4.5 Kuitansi pembayaran (PDF)
- Setiap pembayaran berstatus `verified` dapat diunduh kuitansinya sebagai PDF (Dompdf) melalui `GET /manage/pembayaran/{payment}/kuitansi` (owner/staf dengan akses properti) atau `GET /portal/pembayaran/{payment}/kuitansi` (penghuni pemilik tagihan). Pembayaran `pending`/`ditolak` → 404.
- Nomor kuitansi `KW-YYYYMMDD-#####`, memuat nama pembayar, properti & unit, nomor tagihan/booking, periode, metode, tanggal bayar, verifikator, nominal, dan **terbilang rupiah** (`terbilang()`), serta keterangan sah tanpa tanda tangan basah. Tombol **Kuitansi** tersedia di riwayat pembayaran (detail tagihan manager, detail tagihan portal, dan riwayat pembayaran portal).

### 4.6 Rencana cicilan tagihan
- Owner/staf berizin `invoices.manage` dapat membuat rencana cicilan dari detail tagihan (**Buat rencana cicilan**): pilih jumlah **2–12 cicilan** dan **tanggal jatuh tempo cicilan pertama** (cicilan berikutnya jatuh tempo setiap bulan). Dasar pembagian adalah **sisa tagihan** saat rencana dibuat; cicilan pertama s.d. ke-(n-1) bernilai sama dan cicilan terakhir menampung selisih pembulatan sehingga totalnya tepat. Tagihan yang dibatalkan/lunas atau sudah memiliki rencana ditolak.
- Tabel `invoice_installments` (`invoice_id`, `installment_no`, `amount`, `due_date`); `payments.installment_id` menandai pembayaran milik cicilan tertentu. Status cicilan diturunkan dari pembayaran terverifikasi: **Belum bayar**, **Sebagian**, **Terlambat** (lewat jatuh tempo dan masih bersisa), atau **Lunas**.
- **Portal penghuni**: halaman tagihan menampilkan tabel **Rencana cicilan** dengan tombol **Bayar** per cicilan (`/portal/tagihan/{invoice}?cicilan={installment}`). Cicilan terpilih disorot; nominal QRIS dinamis dan instruksi transfer mengikuti **sisa cicilan terpilih**; form mengirim `installment_id`. Satu cicilan hanya boleh memiliki satu pembayaran pending; cicilan lain tetap dapat dibayar. Tanpa `installment_id` pada tagihan bercicilan → error validasi.
- **Pengelola**: detail tagihan menampilkan status tiap cicilan; modal **Catat pembayaran** meminta pilihan cicilan (default cicilan belum lunas pertama) dan nominal dibatasi sisa cicilan terpilih. Riwayat pembayaran menampilkan **Cicilan ke-N**.
- **Hapus rencana** (`DELETE /manage/tagihan/{invoice}/cicilan`) hanya diizinkan bila belum ada pembayaran `pending`/`verified` yang terikat cicilan (pembayaran ditolak dilepas tautannya). Pembuatan/penghapusan rencana dicatat di audit log dan penghuni diberi notifikasi saat rencana dibuat. Denda keterlambatan otomatis (`LateFeeService`) ditambahkan ke cicilan terakhir yang belum lunas agar total cicilan tetap sama dengan total tagihan.

> Tangkapan layar: [`12-pembayaran.jpg`](screenshots/12-pembayaran.jpg), [`11-detail-tagihan.jpg`](screenshots/11-detail-tagihan.jpg), [`15-qris.jpg`](screenshots/15-qris.jpg), [`20-portal-tagihan-bayar.jpg`](screenshots/20-portal-tagihan-bayar.jpg), [`43-manage-cicilan.jpg`](screenshots/43-manage-cicilan.jpg).

### 4.7 Dokumen PDF tagihan & kontrak sewa
- `DocumentPdfService` (Dompdf, A4, font DejaVu Sans) menghasilkan dua dokumen:
  - **Tagihan/invoice PDF** (`documents/invoice-pdf.blade.php`): kop nama situs, nomor tagihan, status, data penghuni, properti/unit, periode, jatuh tempo, rincian **Biaya sewa** + **Denda keterlambatan** (bila ada), ringkasan Total/Sudah dibayar/Sisa, tabel **Rencana cicilan** (bila tagihan bercicilan), catatan, daftar rekening aktif properti + panduan pembayaran QRIS/transfer, dan footer waktu cetak.
  - **Surat Perjanjian Sewa** (`documents/tenancy-contract.blade.php`): nomor kontrak `KTR-#####`, identitas Pengelola (owner pertama) & Penyewa, Pasal 1 Objek Sewa (properti, alamat, unit, luas/kapasitas), Pasal 2 Jangka Waktu, Pasal 3 Harga Sewa & Tata Cara Pembayaran (biaya, siklus, jatuh tempo, denda keterlambatan properti, deposit), Pasal 4 Deposit (termasuk rincian bila sudah diselesaikan), Pasal 5 Hak & Kewajiban, Pasal 6 Pengakhiran & Penyelesaian, kolom tanda tangan, dan keterangan dokumen elektronik.
- **Rute**: pengelola `GET /manage/tagihan/{invoice}/pdf` (izin `invoices.manage`/`payments.verify`/`payments.record` pada properti) dan `GET /manage/kontrak/{tenancy}/pdf` (`tenancies.manage`/`tenants.manage`/`invoices.manage`); penghuni `GET /portal/tagihan/{invoice}/pdf` dan `GET /portal/kontrak/{tenancy}/pdf` (hanya data miliknya; lainnya 404). Respons `inline` `application/pdf` dengan nama berkas `tagihan-{nomor}.pdf` / `kontrak-sewa-{id}.pdf`.
- Tombol **Unduh PDF** tersedia di header detail tagihan pengelola & portal, **Kontrak PDF** di detail kontrak pengelola, serta **Unduh kontrak PDF** di kartu kontrak dashboard portal.

## 5. Properti & Unit

**Properti** (`properties`):
- Jenis: `kos`, `kontrakan`, `campuran`; nama, slug unik, deskripsi, alamat, kota, provinsi, kode pos, WhatsApp, titik peta (latitude/longitude), urutan tampil.
- Foto cover + galeri (hingga 8 foto; JPG/PNG/WebP maks. 4 MB per file), fasilitas properti (many-to-many).
- Publikasi (`is_published`) dan pengaturan booking per properti: `booking_enabled`, `booking_hold_minutes`, `dp_type` (`fixed`/`percent`), `dp_value`.
- **Denda keterlambatan** per properti: `late_fee_type` (`none`/`fixed`/`percent`), `late_fee_value`, `late_fee_grace_days` (0–90). Form properti menampilkan bagian **Denda keterlambatan**; nilai persentase dibatasi 0–100%.
- Hapus properti hanya owner. Edit properti dapat didelegasikan ke staf lewat izin `properties.update`; membuat/menghapus properti khusus owner.

**Unit** (`units`):
- Nama, tipe sewa (`per_room` atau `whole_unit`), siklus tagihan (`monthly`/`yearly`), harga, deposit, luas (m²), kapasitas, deskripsi, fasilitas, urutan.
- Status operasional: `active`, `maintenance`, `inactive`. **Hunian/ketersediaan dihitung dari kontrak & booking**, bukan dari kolom status.
- Satu unit tidak boleh memiliki dua kontrak aktif yang tumpang tindih.

## 5A. Kalender Ketersediaan Unit

- Halaman `/manage/kalender` (menu **Kalender**) menampilkan **timeline bulanan per unit**: setiap unit memiliki strip hari 1 s.d. akhir bulan dengan warna penanda **Kosong**, **Kontrak aktif** (emerald), **Booking** (sky), **Perawatan** (amber), dan **Nonaktif** (slate).
- **Sumber data**: kontrak `active` yang rentangnya beririsan dengan bulan terpilih; booking berstatus `pending_payment`, `waiting_verification`, atau `confirmed` yang menahan slot; status unit `maintenance`/`inactive` (satu bulan penuh). Bila beberapa event bertumpang tindih pada hari yang sama, prioritas tampilan: kontrak > booking > perawatan/nonaktif. Event yang melewati batas bulan dipotong (clipping) ke hari pertama/terakhir bulan.
- **Ringkasan**: total unit, unit kosong sebulan penuh, unit dengan kontrak aktif, unit dengan booking, dan unit perawatan. Setiap unit menampilkan jumlah hari kosong, status hari ini (bila bulan berjalan), badge status unit, dan daftar event yang dapat diklik menuju detail kontrak/booking/unit.
- **Filter & navigasi**: pilih properti, input bulan (`type=month`), serta tombol **Sebelumnya/Berikutnya**. Bulan tidak valid jatuh kembali ke bulan berjalan; filter properti di luar wewenang diabaikan.
- **Otorisasi**: pengguna dengan `units.manage`, `tenancies.manage`, `bookings.view`, atau `bookings.manage` pada properti; staf hanya melihat unit properti yang ditugaskan. Controller: `AvailabilityController`.

> Tangkapan layar: [`47-kalender-ketersediaan.jpg`](screenshots/47-kalender-ketersediaan.jpg).

## 6. Penghuni & Kontrak

- **Penghuni** (`tenants`): nama, telepon, email, nomor identitas, alamat, catatan, properti asal. Dapat dihubungkan ke akun portal (`user_id`); owner/staf berizin `tenants.manage` dapat mengirim undangan aktivasi portal (tautan berlaku 7 hari).
- **Kontrak** (`tenancies`): properti, unit, penghuni, tanggal mulai, tanggal akhir (opsional), siklus & harga sewa, deposit, status (`active`, `ended`, `cancelled`), catatan, `booking_id` bila berasal dari booking.
- Mengakhiri kontrak: `end_date` = hari ini, `ended_at` diisi, status → `ended`, dan tagihan belum dibayar yang periodenya dimulai **setelah hari ini** dibatalkan otomatis.

### 6.1 Perpanjangan sewa online
- Penghuni membuka `/portal/perpanjangan` → memilih kontrak aktif (yang memiliki `end_date`) dan durasi **1–24 siklus** (bulan/tahun sesuai kontrak) + catatan → `POST /portal/perpanjangan`. Sistem menghitung periode baru (mulai sehari setelah `end_date`) dan total estimasi, memeriksa **bentrok unit** terhadap booking/kontrak lain (`assertUnitAvailable`), serta memastikan tidak ada pengajuan `pending` ganda. Pengajuan disimpan di `tenancy_renewals` dan notifikasi dikirim ke owner/staf dengan `tenancies.manage`.
- Owner/staf berizin melihat kartu **Pengajuan perpanjangan sewa** di menu Kontrak (`/manage/kontrak`) dan dapat **Setujui** atau **Tolak** (dengan alasan):
  - **Setujui** (transaksi terkunci): memeriksa ulang bentrok unit, memperpanjang `tenancies.end_date`, membuat **satu tagihan per periode baru** via `BillingService::createInvoiceForPeriod` (due date = awal periode), mencatat audit log, dan memberi tahu penghuni (email + in-app `invoice`).
  - **Tolak**: status `rejected` + alasan, `end_date` tidak berubah, penghuni diberi tahu (email + in-app `booking`).
- Kontrak tanpa `end_date` tidak dapat diperpanjang; pengajuan baru bisa dibuat setelah pengajuan sebelumnya diputuskan.

### 6.2 Deposit & check-out
- Setelah kontrak berstatus `ended` dan memiliki `deposit_amount > 0`, owner/staf dengan `tenancies.manage` dapat menekan **Selesaikan deposit** di detail kontrak (`POST /manage/kontrak/{tenancy}/deposit`).
- Form meminta **potongan** (0 s.d. nilai deposit) dan catatan opsional; dana dikembalikan dihitung otomatis `deposit_amount - potongan`. Hasil disimpan di `deposit_deduction_amount`, `deposit_refund_amount`, `deposit_note`, `deposit_settled_at`, `deposit_settled_by`.
- Validasi: kontrak masih aktif, deposit 0, potongan melebihi deposit, atau penyelesaian ganda ditolak dengan pesan jelas. Penyelesaian dicatat di audit log (`tenancy.deposit_settled`) dan penghuni menerima notifikasi email/in-app berisi rincian potongan & dana dikembalikan.
- Detail kontrak menampilkan kartu **Deposit & check-out** (deposit awal, potongan, dana dikembalikan, catatan, waktu & petugas).

> Tangkapan layar: [`08-properti.jpg`](screenshots/08-properti.jpg), [`10-tagihan.jpg`](screenshots/10-tagihan.jpg), [`28-portal-perpanjangan.jpg`](screenshots/28-portal-perpanjangan.jpg), [`29-manage-perpanjangan.jpg`](screenshots/29-manage-perpanjangan.jpg), [`37-kontrak-deposit.jpg`](screenshots/37-kontrak-deposit.jpg).

## 7. Tagihan & Pengingat

- Nomor tagihan unik, periode `period_start` s.d. `period_end` (inklusif), jatuh tempo = `period_start`.
- **Generator otomatis** (`BillingService`, command `invoices:generate` harian 01:00): membuat tagihan periode berikutnya dengan jendela **H-7** untuk kontrak bulanan dan **H-30** untuk kontrak tahunan; idempoten (unique `tenancy_id + period_start`).
- Tombol **Generate tagihan** di menu Tagihan menjalankan proses yang sama secara manual.
- Tagihan dapat dibatalkan (kecuali sudah ada pembayaran terverifikasi) dan tagihan belum bayar dapat dibatalkan saat kontrak diakhiri.
- **Pengingat email** (`reminders:send` harian 08:00): H-3 sebelum jatuh tempo, pada hari jatuh tempo, dan setelah lewat jatuh tempo (diulang tiap 7 hari selama belum lunas). Penanda disimpan di kolom `reminder_h3_at`, `reminder_due_at`, `reminder_overdue_at`.
- **Pengingat WhatsApp manual**: tagihan belum lunas (unpaid/partial) dengan nomor telepon penghuni menampilkan tautan **Ingatkan via WhatsApp** di daftar & detail tagihan. Tautan `wa.me` berisi pesan siap kirim: nama penghuni, nomor tagihan, properti/unit, sisa tagihan, status jatuh tempo, dan arahan membayar lewat portal. Tidak ada pengiriman otomatis; staf menekan tautan dan mengirim dari WhatsApp pribadi.
- **Denda keterlambatan otomatis** (`LateFeeService`, command `fees:apply` harian 01:30): untuk setiap properti ber-`late_fee_type` `fixed`/`percent`, tagihan `unpaid`/`partial` yang tanggal jatuh temponya **lewat lebih dari masa tenggang** (`due_date + grace_days < tanggal acuan`) dan belum pernah didenda (`late_fee_applied_at` kosong) dikenai denda satu kali. Denda tetap = `late_fee_value`; persentase = `late_fee_value% × nilai tagihan`. Nilai denda **ditambahkan ke `invoices.amount`** (total tagihan) dan dicatat di `late_fee_amount` + `late_fee_applied_at`, sehingga sisa tagihan, pembayaran, dan laporan otomatis mengikuti total baru. Sistem mencatat audit log (`invoice.late_fee_applied`) dan mengirim notifikasi email/in-app kategori `invoice` ke penghuni. Detail tagihan pengelola & portal menampilkan rincian **Biaya sewa + Denda keterlambatan = Total tagihan**; tagihan lunas/dibatalkan tidak didenda.
- Command `php artisan fees:apply --date=YYYY-MM-DD` dapat dijalankan manual (idempoten; aman diulang).

> Tangkapan layar: [`10-tagihan.jpg`](screenshots/10-tagihan.jpg), [`11-detail-tagihan.jpg`](screenshots/11-detail-tagihan.jpg), [`38-tagihan-denda.jpg`](screenshots/38-tagihan-denda.jpg).

## 8. Pengeluaran

- Kategori pengeluaran dapat ditambah (unik per nama): Listrik, Air, Internet, Kebersihan, Perbaikan, Gaji & Honor, Perlengkapan, Pajak & Retribusi, Lainnya (default seeder).
- Pengeluaran mencatat properti, kategori, tanggal, nominal, deskripsi, bukti opsional (JPG/PNG/PDF maks. 5 MB, privat), dan pembuat.
- Filter berdasarkan properti, kategori, dan rentang tanggal. Total filter & bulan berjalan ditampilkan di ringkasan.

> Tangkapan layar: [`13-pengeluaran.jpg`](screenshots/13-pengeluaran.jpg).

## 9. Laporan

Semua laporan mengikuti prinsip **berbasis kas** dan dibatasi pada properti yang dapat diakses pengguna. Izin `reports.finance` diperlukan untuk angka keuangan/laba-rugi; `reports.view` untuk laporan non-finansial (hunian, booking) dan ringkasan dasar.

| Tab | Isi |
| --- | --- |
| **Keuangan** | Ringkasan pemasukan (kas), pengeluaran, laba-rugi kas, piutang belum lunas, DP booking diterima, pendapatan sewa (`pemasukan − DP`), pembayaran menunggu verifikasi, total piutang tercatat; arus kas bulanan; pemasukan per metode beserta porsi (%); rincian pemasukan (pembayaran terverifikasi); pengeluaran per kategori; daftar piutang & umur tunggakan; rincian pengeluaran |
| **Hunian & Booking** | Total unit, unit aktif, terisi, tersedia, maintenance, nonaktif, tingkat hunian per properti; ringkasan booking per status |
| **Audit Staf** (owner) | Log aktivitas: waktu, pengguna, properti, aksi, deskripsi |

**Rumus penting:**
- **Pemasukan** = total `payments` berstatus `verified` berdasarkan tanggal bayar (`paid_at`) dalam periode.
- **DP** = pembayaran terverifikasi yang terkait booking (`booking_id != null`), dihitung **sekali** saat diterima. Saat booking dikonversi dan DP dialokasikan ke tagihan, DP **tidak** dihitung lagi sebagai pemasukan sewa.
- **Pendapatan sewa** = pemasukan − DP diterima.
- **Pengeluaran** = total `expenses` pada rentang tanggal.
- **Laba-rugi kas** = pemasukan − pengeluaran.
- **Umur tunggakan** dikelompokkan `1–30 hari`, `31–60 hari`, `> 60 hari` (yang belum jatuh tempo masuk kelompok "Belum jatuh tempo" pada ringkasan laporan).
- Filter properti hanya menampilkan properti yang dapat diakses pengguna; staf non-owner tidak dapat membuka `/manage/properti/baru`, `/manage/staf`, `/manage/qris`, atau `/manage/pengaturan`.

**Ekspor laporan** (pilih format lalu klik bagian yang diinginkan; mengikuti filter periode & properti aktif):
- **CSV** — delimiter `;` + BOM UTF-8, langsung rapi di Excel berbahasa Indonesia.
- **Excel (`.xlsx`)** — berkas Office Open XML asli (satu sheet per bagian, judul & header tebal) yang dibuat tanpa dependensi spreadsheet tambahan.
- **PDF** — dirender server-side dengan Dompdf (A4, header laporan, periode, cakupan properti, tabel dengan header berulang antar halaman).
- Bagian yang tersedia: **Ringkasan Keuangan** (metrik utama, arus kas bulanan, pemasukan per metode + porsi, pengeluaran per kategori, umur tunggakan), **Pemasukan**, **Pengeluaran**, **Piutang**, dan **Hunian & Booking**.
- Otorisasi ekspor mengikuti izin laporan: staf tanpa `reports.finance` mendapat 403 untuk bagian keuangan dan hanya dapat mengekspor Hunian & Booking. Nilai `section`/`format` yang tidak dikenal jatuh ke default aman (`income`/`csv`).
- Tombol **Cetak** tetap tersedia untuk mencetak halaman laporan dari browser.

> Tangkapan layar: [`14-laporan.jpg`](screenshots/14-laporan.jpg).

## 9A. Rekonsiliasi Mutasi Bank & QRIS

- Halaman `/manage/rekonsiliasi` (menu **Rekonsiliasi**; owner atau staf dengan `payments.verify`/`payments.record`/`invoices.manage`) menampilkan ringkasan **Belum cocok / Tercocokkan / Diabaikan / Total**, form impor mutasi, template CSV & XLSX (`/manage/rekonsiliasi/template/{format}`), filter status & properti, serta daftar mutasi (maks. 200 terbaru) lengkap dengan saran tagihan.
- **Impor** (`POST /manage/rekonsiliasi/impor`): CSV/TXT/XLSX via `SpreadsheetReader` (maks. 5 MB, 2.000 baris). Kolom wajib `tanggal`, `nominal`; opsional `keterangan`, `referensi`, `bank`, `metode`, `properti`. Nominal harus > 0 (mutasi masuk); `metode` `transfer`/`qris`/`tunai` (default transfer, otomatis QRIS bila keterangan/bank menyebut "QRIS"). `properti` kosong = boleh dicocokkan ke semua properti yang menjadi wewenang pengguna. Duplikat (hash tanggal+nominal+keterangan+referensi+properti) dan baris tidak valid dilewati serta dilaporkan per nomor baris.
- **Cocok otomatis** (dijalankan setelah impor dan tombol **Cocokkan semua otomatis**): `ReconciliationService` mencari tagihan `unpaid`/`partial` (atau cicilan) pada properti yang relevan yang **sisanya sama persis** dengan nominal mutasi. Bila ada pembayaran `pending` dengan nominal yang sama, pembayaran itu yang diverifikasi. Bila tidak ada pembayaran pending, sistem membuat pembayaran `verified` (metode sesuai mutasi, `paid_at` = tanggal mutasi, catatan "Rekonsiliasi mutasi: ..."), menghitung ulang status tagihan, mencatat audit log `payment.reconciled`, dan mengirim notifikasi ke penghuni.
- **Pemilihan kandidat**: skor diberikan bila keterangan/referensi/nama bank memuat nomor tagihan (+100), nama penghuni (+50), nama unit (+10), atau frasa "cicilan ke-N" (+30). Kandidat dengan skor tertinggi menang; bila dua kandidat atau lebih memiliki skor tertinggi yang sama, mutasi **tidak** dicocokkan (`unmatched`) dan catatan menjelaskan jumlah kandidat — pengguna dapat memperjelas keterangan atau mencatat pembayaran manual.
- **Tindakan lain**: **Cocokkan otomatis** per mutasi (coba ulang setelah tagihan berubah) dan **Abaikan** (status `ignored`, tidak dicocokkan lagi; mutasi yang sudah tercocokkan tidak dapat diabaikan). Detail tagihan hasil pencocokan dapat dibuka dari daftar mutasi. Tabel: `bank_mutations`; model: `BankMutation`; service: `ReconciliationService`.

> Tangkapan layar: [`44-manage-rekonsiliasi.jpg`](screenshots/44-manage-rekonsiliasi.jpg).

## 10. Portal Penghuni

- **Dashboard**: ringkasan total belum dibayar, tagihan terlambat, pembayaran menunggu verifikasi, total sudah dibayar, info kontrak aktif, tagihan terbaru, dan pembayaran terbaru.
- **Tagihan**: daftar & detail tagihan (lunas/belum/terlambat), tombol cetak, QRIS dinamis + rekening bank, form kirim bukti (metode QRIS/transfer + catatan + file), serta riwayat pembayaran.
- **Pembayaran**: seluruh riwayat pembayaran beserta status, tanggal kirim/verifikasi, dan alasan penolakan.
- Hanya data milik penghuni yang bersangkutan (berdasarkan `tenants.user_id`) yang dapat diakses.

- **Notifikasi**: penghuni menerima notifikasi in-app (lonceng di header) saat pembayaran diverifikasi/ditolak, tagihan baru terbit, pengingat, booking dikonversi, perpanjangan disetujui/ditolak, atau kontrak berakhir; dapat diaktifkan sebagai notifikasi browser/Web Push (lihat Bagian 15 & 16).
- **Perpanjangan sewa**: menu **Perpanjangan** (`/portal/perpanjangan`) berisi kontrak aktif, formulir pengajuan perpanjangan, estimasi total, dan riwayat status pengajuan.
- **Kuitansi**: tombol **Kuitansi** pada setiap pembayaran terverifikasi di riwayat pembayaran portal (`/portal/pembayaran/{payment}/kuitansi`).
- **Lapor kerusakan**: menu **Lapor Kerusakan** (`/portal/laporan`) — penghuni memilih kontrak aktif, mengisi judul & deskripsi kerusakan, mengunggah foto opsional (JPG/PNG/WEBP maks. 4 MB), lalu memantau riwayat laporan beserta status (Baru/Diproses/Selesai/Ditolak), catatan pengelola, petugas, dan foto. Hanya kontrak & laporan milik penghuni yang dapat diakses.
- **Pengumuman**: menu **Pengumuman** (`/portal/pengumuman`) menampilkan pengumuman properti yang terkait dengan kontrak penghuni; maksimal 3 pengumuman terbaru juga tampil sebagai kartu di dashboard portal.

> Tangkapan layar: [`18-portal.jpg`](screenshots/18-portal.jpg), [`19-portal-tagihan.jpg`](screenshots/19-portal-tagihan.jpg), [`20-portal-tagihan-bayar.jpg`](screenshots/20-portal-tagihan-bayar.jpg), [`21-portal-riwayat.jpg`](screenshots/21-portal-riwayat.jpg), [`34-portal-lapor-kerusakan.jpg`](screenshots/34-portal-lapor-kerusakan.jpg), [`36-portal-pengumuman.jpg`](screenshots/36-portal-pengumuman.jpg).

## 10A. Laporan Kerusakan & Pengumuman (Pengelola)

- **Laporan Kerusakan** (`/manage/laporan-kerusakan`, izin `maintenance.manage`): ringkasan jumlah laporan Baru/Diproses/Selesai/Total, filter properti & status, daftar laporan dengan foto, serta modal **Tinjau** untuk mengubah status (`open`, `in_progress`, `resolved`, `rejected`) dan menulis catatan. Alasan wajib diisi bila laporan ditolak. Setiap perubahan status memberi tahu penghuni (email + in-app) dan dicatat di audit log (`maintenance.updated`). Saat laporan baru dikirim, owner/staf berizin menerima notifikasi in-app + Web Push kategori `general`.
- **Pengumuman** (`/manage/pengumuman`, izin `tenants.manage`): form kirim pengumuman (properti, judul, isi maks. 2.000 karakter) + riwayat dengan tombol hapus. Saat dikirim, seluruh penghuni dengan kontrak **aktif** pada properti tersebut menerima notifikasi (email/in-app/Web Push kategori `general`), dan pengumuman langsung tampil di portal. Audit log mencatat `announcement.published` beserta jumlah penerima dan `announcement.deleted`.

> Tangkapan layar: [`33-manage-laporan-kerusakan.jpg`](screenshots/33-manage-laporan-kerusakan.jpg), [`35-manage-pengumuman.jpg`](screenshots/35-manage-pengumuman.jpg).

## 11. Multi-Staf & Izin

Setiap staf ditugaskan ke satu atau lebih properti lewat tabel `property_user` (`preset`, `permissions` JSON opsional, `status`). Staf hanya bisa melihat data properti yang ditugaskan.

| Izin granular | Label | Admin Properti | Operasional | Keuangan |
| --- | --- | :---: | :---: | :---: |
| `properties.update` | Ubah data properti | ✅ | ✅ | — |
| `units.manage` | Kelola kamar/unit | ✅ | ✅ | — |
| `tenants.manage` | Kelola penghuni | ✅ | ✅ | — |
| `tenancies.manage` | Kelola kontrak sewa | ✅ | ✅ | — |
| `bookings.view` | Lihat booking | ✅ | ✅ | ✅ |
| `bookings.manage` | Kelola booking & check-in | ✅ | ✅ | — |
| `bookings.verify` | Verifikasi DP booking | ✅ | — | ✅ |
| `inquiries.manage` | Kelola prospek | ✅ | ✅ | — |
| `maintenance.manage` | Kelola laporan kerusakan | ✅ | ✅ | — |
| `invoices.manage` | Kelola tagihan | ✅ | — | ✅ |
| `payments.verify` | Verifikasi pembayaran | ✅ | — | ✅ |
| `payments.record` | Catat pembayaran manual | ✅ | — | ✅ |
| `expenses.manage` | Kelola pengeluaran | ✅ | — | ✅ |
| `reports.view` | Lihat laporan dasar | ✅ | ✅ | ✅ |
| `reports.finance` | Lihat laporan keuangan & laba-rugi | ✅ | — | ✅ |

- Izin setiap staf dapat **disesuaikan per properti** (toggle granular) saat mengundang atau mengedit penugasan.
- **Khusus owner** (`role = manager`): mengelola staf & penugasan, membuat/menghapus properti, mengatur rekening bank, mengatur QRIS, melihat audit staf, dan mengelola langganan organisasi. Identitas situs platform diatur admin platform (`/platform/pengaturan`). Staf yang membuka URL khusus owner akan diarahkan kembali ke dashboard (permintaan JSON → 403).
- Catatan perilaku: staf **Operasional** dapat melihat daftar & bukti pembayaran propertinya secara read-only (karena memiliki `bookings.view`), tetapi tombol/aksi verifikasi ditolak backend. Staf **Keuangan** tidak melihat menu Unit (tidak memiliki `units.manage`).
- Audit log mencatat aksi penting (pembayaran diverifikasi/ditolak, booking, tagihan, pengeluaran, staf, QRIS, pengaturan, dsb.) dengan pengguna, properti, dan waktu.

> Tangkapan layar: [`16-staf.jpg`](screenshots/16-staf.jpg).

## 12. Pengaturan Situs & Rekening

- **Identitas situs** (khusus **admin platform**, `/platform/pengaturan`): nama situs/brand, tagline, deskripsi, nomor WhatsApp utama, alamat, catatan footer. Perubahan langsung berlaku di website publik & judul halaman. Owner organisasi melihat informasi bahwa identitas situs dikelola admin platform dan tidak dapat mengubahnya dari `/manage/pengaturan`.
- **Rekening bank resmi** per properti: nama bank, nomor rekening, atas nama, status aktif. Hanya rekening aktif yang tampil di website publik dan halaman pembayaran. Owner dapat menambah, mengubah, menghapus, dan menonaktifkan rekening.

> Tangkapan layar: [`17-pengaturan.jpg`](screenshots/17-pengaturan.jpg).

## 13. Prospek (Inquiry)

- Form "Tanya / ingin survei" di halaman detail properti menyimpan prospek (nama, telepon, email, properti, unit opsional, pesan).
- Staf dengan `inquiries.manage` dapat melihat daftar prospek, mengubah status (`new`, `contacted`, `closed`), membuka chat WhatsApp (`wa.me`), dan menghapus prospek.

## 14. Akun & Reset Kata Sandi

- **Login/logout** dengan rate limit 10 percobaan/menit; akun nonaktif (`is_active = false`) ditolak dan diarahkan sesuai peran setelah masuk.
- **Undangan aktivasi** staf & penghuni: token acak 64 karakter, berlaku 7 hari, sekali pakai; tautan juga ditampilkan sebagai flash di dashboard.
- **Lupa kata sandi mandiri** (`/lupa-sandi` → tautan email → `/reset-sandi/{token}?email=...`):
  - email yang dimasukkan selalu mendapat pesan yang sama (tidak membocorkan apakah email terdaftar); hanya akun **aktif** yang dibuatkan token & dikirimi email;
  - token acak 64 karakter disimpan dalam bentuk **hash** di tabel `password_reset_tokens`, berlaku **60 menit**, dan dihapus setelah berhasil dipakai (sekali pakai);
  - halaman reset menampilkan formulir kata sandi baru (minimal 8 karakter + konfirmasi); tautan yang salah/kedaluwarsa menampilkan ajakan meminta tautan baru;
  - rate limit 6 permintaan/menit untuk kirim tautan maupun reset; `remember_token` dirotasi dan aktivitas dicatat di audit log;
  - email dikirim lewat `notify_email()`; di lokal dengan `MAIL_MAILER=log` tautan tercatat di `storage/logs/laravel.log`, di produksi gunakan SMTP.
- **Profil** (`/profil`): ubah nama, email, nomor telepon, dan kata sandi (memasukkan kata sandi saat ini).

### 14.1 Verifikasi dua langkah (2FA owner & staf)
- Tersedia untuk akun owner (`role = manager`) dan staf (`role = staff`) melalui `User::canUseTwoFactor()`; akun penghuni portal tidak melihat kartu 2FA dan endpoint 2FA mengembalikan 403.
- **Aktivasi**: Profil → **Aktifkan verifikasi dua langkah** → server membuat rahasia TOTP acak (Base32, 160-bit) + 8 kode pemulihan, menampilkan **kode QR** (`otpauth://totp/...`) dan kunci manual. Owner memindai dengan aplikasi autentikator lalu memasukkan kode 6 digit untuk konfirmasi (`POST /profil/dua-faktor/konfirmasi`). Setelah aktif, kode pemulihan ditampilkan **sekali** di layar (flash).
- **Login**: setelah email + kata sandi benar, owner/staf dengan 2FA aktif diarahkan ke `/masuk/dua-faktor` (belum login) dan harus memasukkan kode TOTP 6 digit **atau** kode pemulihan sekali pakai. Rate limit 6 percobaan/menit. TOTP memakai HMAC-SHA1, periode 30 detik, toleransi ±1 langkah, dan `two_factor_last_step` mencegah kode yang sama dipakai ulang (anti-replay). Kode pemulihan yang dipakai langsung dihapus dari daftar.
- **Kelola**: buat ulang 8 kode pemulihan (kata sandi saat ini) dan nonaktifkan 2FA (kata sandi + kode TOTP/pemulihan). Rahasia dan kode pemulihan disimpan terenkripsi (`encrypted` / `encrypted:array` dengan `APP_KEY`), disembunyikan dari serialisasi model, dan tidak pernah dikirim ke frontend selain kode QR saat setup.
- Kolom `users`: `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `two_factor_last_step` (migrasi `2026_12_30_000020`). Service: `App\Services\TwoFactorService`; halaman: `Auth/TwoFactorChallenge` + kartu 2FA di `Profile`.

### 14.2 Impor data awal (khusus owner)
- Halaman `/manage/impor` (menu **Impor Data**, hanya owner) mendukung empat jenis data: **Unit**, **Penghuni**, **Kontrak**, dan **Pembayaran / Saldo Awal**, dengan unduhan **Template CSV** & **Template XLSX** (`/manage/impor/template/{type}/{format}`).
- **Berkas**: CSV/TXT (pemisah `;`, `,`, atau tab; BOM UTF-8 didukung) atau XLSX (sheet pertama; `sharedStrings`, `inlineStr`, sel numerik). Maksimal 5 MB dan 2.000 baris data per unggahan; rate limit 10/menit.
- **Pemetaan header**: baris pertama berisi nama kolom (tidak peka huruf besar/kecil; spasi/tanda hubung menjadi garis bawah). Alias umum diterima (mis. `nama`/`name`, `harga`/`price`, `tanggal_mulai`/`start_date`). Kolom wajib yang hilang → pesan error di field `file`.
- **Validasi per baris** (baris gagal dilewati, baris lain tetap diproses):
  - **Unit**: properti (nama/slug) harus ada; `nama_unit` unik per properti; `harga` > 0; `tipe_sewa` `per_kamar`/`unit_utuh`; `siklus` `bulanan`/`tahunan`; `status` `active`/`maintenance`/`inactive`; kapasitas 1–20.
  - **Penghuni**: properti harus ada; nama wajib; email valid & unik bila diisi; kolom kontak/NIK/alamat divalidasi panjangnya.
  - **Kontrak**: properti, unit (nama unit di properti), tanggal mulai, harga sewa > 0 wajib; tanggal akhir opsional (wajib untuk `ended`) dan tidak sebelum tanggal mulai; tanggal jatuh tempo 1–28; penghuni dicari berdasarkan email lalu nama di properti yang sama, atau dibuat baru bila belum ada; **kontrak aktif yang bentrok** dengan kontrak aktif lain pada unit yang sama dilewati. Kontrak aktif otomatis membuat **tagihan pertama** (due date = tanggal mulai); status `ended` mengisi `ended_at` tanpa membuat tagihan.
  - **Pembayaran / Saldo Awal**: properti, `nomor_tagihan` (harus sudah ada dan milik properti tersebut), `tanggal_bayar` (boleh dengan jam `HH:MM`), dan `nominal` > 0 wajib; `metode` `transfer`/`qris`/`tunai`, `status` `verified` (default) atau `pending`, `cicilan_ke` opsional untuk tagihan bercicilan (kosong = cicilan belum lunas pertama), `referensi` & `catatan` opsional. Tagihan dibatalkan/lunas, pembayaran pending yang belum selesai, atau nominal melebihi sisa tagihan/cicilan dilewati. Pembayaran `verified` langsung mengurangi sisa tagihan (status tagihan dihitung ulang) dan diberi catatan "Impor riwayat: ..."; **tidak** mengirim notifikasi ke penghuni.
- **Format angka & tanggal**: angka menerima `1.500.000`, `1500000`, `1500000.00`, atau `Rp 1.500.000`; tanggal menerima `YYYY-MM-DD`, `DD/MM/YYYY`, `DD-MM-YYYY`, `YYYY/MM/DD`, `DD.MM.YYYY`, atau serial tanggal Excel.
- **Hasil impor**: ringkasan total/berhasil/dilewati + daftar maksimal 100 baris gagal (nomor baris & pesan). Audit log `data.imported` mencatat jenis, total, berhasil, dan dilewati. Impor **tidak** mengirim email/notifikasi atau undangan portal.
- Service: `SpreadsheetReader` (pembaca CSV/XLSX) dan `ImportService` (validasi & penyimpanan); controller: `Manager\ImportController`.

### 14.3 Perangkat & sesi login
- Kartu **Perangkat & sesi login** di **Profil** menampilkan sesi aktif pengguna dari tabel `sessions` (hanya baris dengan `user_id` pengguna dan `last_activity` dalam batas `SESSION_LIFETIME`): label perangkat (mis. "Chrome di Windows", "Safari di iOS"), IP, waktu terakhir aktif, cuplikan User-Agent, dan penanda **Sesi ini**. Sesi saat ini selalu tampil meski baris database belum terbentuk.
- **Keamanan ID**: frontend tidak pernah menerima ID sesi mentah; setiap sesi diwakili `hash_hmac('sha256', session_id, APP_KEY)`. Pengguna dapat mengeluarkan sesi perangkat lain (`DELETE /profil/sesi/{device}`) atau semua perangkat lain sekaligus (`DELETE /profil/sesi`); sesi saat ini ditolak dengan pesan, dan pengguna tidak dapat mengeluarkan sesi milik pengguna lain.
- **Ganti kata sandi** di Profil otomatis mengeluarkan semua sesi perangkat lain dan menyebutkan jumlahnya di pesan sukses.
- Fitur aktif hanya bila `SESSION_DRIVER=database` (default proyek); pada driver lain kartu menampilkan informasi bahwa manajemen sesi memerlukan driver database dan endpoint pengeluaran mengembalikan 404. Service: `SessionManagementService`.

### 14.4 Log Aktivitas (khusus owner)
- Halaman `/manage/log-aktivitas` (menu **Log Aktivitas**) menampilkan seluruh `activity_logs` terbaru lebih dulu, 30 baris per halaman. Setiap baris memuat waktu, pengguna (nama & peran; "Sistem" bila tanpa pengguna), badge aksi, deskripsi, subjek (`Model #id`), properti, IP, dan detail **perubahan** (key/value JSON) yang dapat dibuka.
- **Filter**: pengguna (`user_id`), aksi (`action`, daftar distinct dari database), properti (`property_id`), rentang tanggal `from`/`to`, dan kata kunci `q` (pencarian case-insensitive pada deskripsi atau nama aksi). Tombol **Reset** mengembalikan filter. Hanya owner (`abort_unless(isManager)`) dan route berada di grup khusus owner; staf yang membuka URL akan diarahkan ke dashboard.
- Controller: `ActivityLogController`; halaman: `Manage/ActivityLogs/Index`.

> Tangkapan layar: [`39-profil-2fa.jpg`](screenshots/39-profil-2fa.jpg), [`40-impor-data.jpg`](screenshots/40-impor-data.jpg), [`41-impor-hasil.jpg`](screenshots/41-impor-hasil.jpg), [`42-login-2fa.jpg`](screenshots/42-login-2fa.jpg), [`45-profil-sesi.jpg`](screenshots/45-profil-sesi.jpg), [`46-log-aktivitas.jpg`](screenshots/46-log-aktivitas.jpg).

## 15. Notifikasi, Browser & Scheduler

### 15.1 Notifikasi email

| Kejadian | Penerima | Keterangan |
| --- | --- | --- |
| Undangan staf / portal penghuni | Email tujuan | Tautan aktivasi juga ditampilkan di dashboard (flash `invite_url`) untuk disalin manual bila email belum aktif |
| Pembayaran DP booking diverifikasi / ditolak | Tamu (`guest_email`) | Disertai alasan penolakan |
| Pembayaran tagihan diverifikasi / ditolak | Penghuni | Disertai alasan penolakan |
| Booking dibatalkan / kedaluwarsa | Tamu | Info alasan pembatalan atau batas waktu hold yang terlewat |
| Booking terkonfirmasi menjadi kontrak (check-in) | Penghuni | Info kontrak & periode sewa |
| Kontrak berakhir | Penghuni | Dikirim saat kontrak diakhiri |
| Tagihan baru | Penghuni | Dikirim oleh command `invoices:generate` (scheduler) |
| Pengingat tagihan | Penghuni | H-3, H, dan overdue (diulang tiap 7 hari) |

Pembuatan booking baru tidak mengirim email (tamu langsung melihat halaman status booking berisi kode booking dan hitung mundur); email baru dikirim saat ada keputusan/kejadian penting di atas.

Email dikirim lewat `notify_email()` (Laravel Notification `AppMailNotification`) dan kegagalan pengiriman dicatat ke log tanpa menggagalkan proses. Di lokal `MAIL_MAILER=log`.

### 15.2 Notifikasi in-app

Setiap `notify_email()` untuk alamat email yang terdaftar sebagai pengguna juga menyimpan **notifikasi in-app** ke tabel `notifications` (Laravel database notification `AppDatabaseNotification` dengan `title`, `body`, dan `url` path relatif). Notifikasi operasional untuk tim pengelola dikirim lewat `notify_staff()` sesuai izin pada properti:

| Kejadian | Penerima (notifikasi in-app) | Tautan |
| --- | --- | --- |
| Booking baru dibuat (hold) | Owner + staf dengan `bookings.view` pada properti | `/manage/booking` |
| Tamu mengirim bukti DP booking | Owner + staf dengan `bookings.verify` / `payments.verify` | `/manage/booking` |
| Penghuni mengirim bukti pembayaran tagihan | Owner + staf dengan `payments.verify` | `/manage/pembayaran` |
| Pesan/prospek baru dari website publik | Owner + staf dengan `inquiries.manage` | `/manage/prospek` |
| Pembayaran/booking diverifikasi atau ditolak, tagihan baru, kontrak berakhir, undangan, reset kata sandi | Pengguna terkait (penghuni/staf/owner) | Sesuai aksi |

- **Lonceng notifikasi** di header dashboard & portal menampilkan badge jumlah belum dibaca; dropdown memuat maksimal 8 notifikasi terbaru, tombol **Tandai semua dibaca**, tautan **Lihat semua notifikasi** (`/notifikasi`, paginasi 20 per halaman), serta tombol **Aktifkan notifikasi browser**.
- Shared prop Inertia `notifications` (`unread_count`, `items` 8 terbaru, `push: { public_key, enabled }`) dikirim untuk pengguna terautentikasi. Endpoint: `GET /notifikasi/terbaru` (JSON polling), `POST /notifikasi/{id}/baca`, `POST /notifikasi/baca-semua`, `POST /notifikasi/push/langganan` (simpan/perpindahan langganan Web Push perangkat), `DELETE /notifikasi/push/langganan` (hapus langganan milik pengguna). Pengguna hanya dapat membaca/menandai/menghapus datanya sendiri (ID milik pengguna lain → 404).
- Klik item menandai notifikasi dibaca lalu mengarahkan ke `url` terkait; URL absolut dari `route()` dinormalkan menjadi path relatif (`app_relative_url()`).

> Tangkapan layar: [`07-dashboard.jpg`](screenshots/07-dashboard.jpg) (dashboard), [`22-notifikasi.jpg`](screenshots/22-notifikasi.jpg) (dropdown notifikasi), [`23-halaman-notifikasi.jpg`](screenshots/23-halaman-notifikasi.jpg) (halaman notifikasi).

### 15.3 Notifikasi browser & Web Push (VAPID)

- **Mengaktifkan**: pengguna membuka lonceng → **Aktifkan notifikasi (termasuk saat app tertutup)** → memberi izin `Notification`. Bila VAPID dikonfigurasi (`webpush.vapid.public_key` + `private_key`, dibuat via `php artisan webpush:vapid --write`), browser berlangganan `PushManager.subscribe({ userVisibleOnly: true, applicationServerKey })` dan langganan (`endpoint`, `keys.p256dh`, `keys.auth`, `content_encoding`) dikirim ke `POST /notifikasi/push/langganan` lalu disimpan di tabel `push_subscriptions` (unik per hash endpoint; bila browser yang sama login akun lain, langganan dipindahkan ke akun tersebut). Tombol **Matikan push** mengirim `DELETE` + `unsubscribe()`.
- **Preferensi kategori**: di **Profil** pengguna dapat memilih kategori yang dikirim sebagai Web Push — **Booking & perpanjangan sewa**, **Pembayaran & verifikasi**, **Tagihan & pengingat**, **Pesan & prospek**, **Akun & keamanan**, **Pengumuman & informasi properti** (disimpan di `users.notification_preferences`). Notifikasi in-app & email tetap tercatat; preferensi hanya membatasi pengiriman push (`User::wantsPushFor()`).
- **Kelola perangkat & uji push**: halaman `/notifikasi` menampilkan kartu **Notifikasi Web Push** berisi status konfigurasi VAPID, daftar perangkat berlangganan (User-Agent + waktu berlangganan, dapat dihapus — hanya milik sendiri), dan tombol **Kirim notifikasi uji** (rate limit 5/menit; membuat notifikasi in-app + push sinkron ke perangkat). Tombol nonaktif bila VAPID belum diatur atau belum ada perangkat.
- **Pengiriman Web Push**: setiap `notify_database()` menyimpan notifikasi in-app lalu mendispatch job antrean **`SendWebPushNotification`** (`afterCommit`, `tries=1`) yang memanggil `WebPushService::sendToUser($user, $title, $body, $url, $category)` (library `minishlink/web-push ^11`, VAPID ES256 + enkripsi `aes128gcm`). Payload JSON `{title, body, url, icon, badge}` dikirim ke endpoint push browser (FCM/Mozilla/Apple/WNS) dengan TTL default 3600 detik; **berjalan walau PWA/aplikasi sedang tertutup**. Pada produksi dengan Cron `queue:work` tiap menit, push dapat tertunda maksimal ±1 menit; gunakan worker antrean berkelanjutan atau `QUEUE_CONNECTION=sync` untuk pengiriman instan. Service worker menerima event `push` dan menampilkan notifikasi sistem; klik notifikasi (event `notificationclick`) memfokuskan tab Herakos atau membuka URL terkait. Langganan yang kedaluwarsa (HTTP 404/410) dihapus otomatis; kegagalan lain dicatat ke log tanpa menggagalkan aksi pengguna. Timeout HTTP default 8 detik (`WEBPUSH_TIMEOUT`).
- **Fallback tanpa VAPID**: bila kunci VAPID belum diisi, tombol berubah menjadi **Aktifkan notifikasi browser**; halaman melakukan polling `/notifikasi/terbaru` setiap **45 detik** dan menampilkan notifikasi sistem via `registration.showNotification` **selama aplikasi/PWA terbuka**. Bila push sudah aktif, polling tidak lagi menampilkan notifikasi ganda (notifikasi sistem ditangani service worker dari Web Push).
- Semua fitur ini membutuhkan **HTTPS** (atau `localhost`/`127.0.0.1` saat pengembangan) dan browser yang mendukung Service Worker + Push API (Chrome/Edge/Firefox/Android; di iOS 16.4+ hanya untuk PWA yang sudah ditambahkan ke Layar Utama).

### 15.4 Scheduler

Jadwal scheduler (timezone `Asia/Jakarta`, `routes/console.php`):

| Command | Jadwal | Fungsi |
| --- | --- | --- |
| `bookings:expire` | `*/5 * * * *` | Hold booking kedaluwarsa → `expired` |
| `invoices:generate` | `0 1 * * *` | Generate tagihan periode berikutnya |
| `fees:apply` | `30 1 * * *` | Terapkan denda keterlambatan pada tagihan lewat jatuh tempo + tenggang |
| `reminders:send` | `0 8 * * *` | Kirim pengingat tagihan |
| `queue:work --stop-when-empty --tries=3` | tiap menit | Proses antrean email/notifikasi |

## 16. Tampilan Mobile & PWA

### 16.1 Tampilan mobile
- Seluruh halaman publik, autentikasi, dashboard pengelola, dan portal penghuni responsif hingga lebar **390px** (dan lebih kecil): navigasi samping berubah menjadi **drawer** dengan tombol menu berlabel, kartu statistik bertumpuk, filter/form membungkus otomatis, modal dapat digulir, dan tabel lebar berada dalam kontainer scroll horizontal (`overflow-x-auto`) tanpa membuat halaman melebar.
- Grid dua kolom memakai `min-w-0` pada anak grid agar tabel/angka panjang tidak memaksa lebar halaman; baris daftar memakai `min-w-0 flex-1` + `truncate` sehingga badge nominal/status tidak terdorong keluar layar.
- Diverifikasi otomatis lewat E2E `Tampilan mobile` (viewport 390×844, `isMobile`): halaman publik (`/`, `/properti`, detail, `/masuk`), owner (`/manage`, `/manage/laporan`, `/manage/tagihan`, detail tagihan), dan portal (`/portal`, `/portal/tagihan`, detail tagihan, `/portal/pembayaran`) — memastikan `window.innerWidth` tetap 390 dan `scrollWidth` tidak melebihi lebar layar, serta drawer menu berfungsi.

> Tangkapan layar mobile: [`06-beranda-mobile.jpg`](screenshots/06-beranda-mobile.jpg), [`24-mobile-dashboard.jpg`](screenshots/24-mobile-dashboard.jpg), [`25-mobile-tagihan.jpg`](screenshots/25-mobile-tagihan.jpg), [`26-mobile-portal-bayar.jpg`](screenshots/26-mobile-portal-bayar.jpg).

### 16.2 PWA (Progressive Web App)
- **Manifest** (`/site.webmanifest`): `id`, `start_url` & `scope` `/`, `display: standalone` (+`display_override`), `lang: id`, `theme_color #059669`, ikon 192 & 512 (maskable), **shortcut** "Cari Properti" (`/properti`) dan "Masuk" (`/masuk`), serta **screenshot** wide (1280×720) & narrow (720×1280) di `public/images/pwa/` untuk install prompt yang lebih kaya.
- **Tautan PWA** di semua halaman: `<link rel="manifest">`, favicon `.ico`/`.svg`, `apple-touch-icon`, `theme-color`.
- **Service worker** (`/sw.js`, didaftarkan otomatis pada build produksi dari `public.js` & `app.tsx`):
  - precache: `/offline.html`, manifest, favicon, ikon, logo mark;
  - aset statis `/build/*`, `/images/*`, `/icons/*`: cache-first + simpan salinan;
  - foto properti `/storage/*`: stale-while-revalidate;
  - navigasi halaman: network-first; saat offline menampilkan **`/offline.html`** (halaman "Anda sedang offline" dengan tombol coba lagi);
  - **tidak pernah** meng-cache halaman terautentikasi (`/manage`, `/portal`, `/notifikasi`, dll.) maupun respons `X-Inertia`/non-GET;
  - `push`: menerima payload Web Push (`title`, `body`, `url`, `icon`, `badge`) dan menampilkan notifikasi sistem walau aplikasi tertutup;
  - `notificationclick`: fokus ke tab aplikasi atau buka URL notifikasi (`data.url`).
- **Tombol "Pasang aplikasi"** muncul otomatis saat browser mengirim `beforeinstallprompt` (Alpine `pwaInstall` di website publik; hook `useInstallPrompt()` di header dashboard/portal). Di iOS/iPadOS, instalasi dilakukan manual lewat Safari → **Bagikan → Tambah ke Layar Utama**.
- Service worker, notifikasi browser & Web Push membutuhkan **HTTPS** (atau `localhost`/`127.0.0.1` saat pengembangan). Saat memperbarui `offline.html`/ikon/manifest, naikkan konstanta `VERSION` di `public/sw.js` agar cache lama dibersihkan.

> Tangkapan layar: [`22-notifikasi.jpg`](screenshots/22-notifikasi.jpg), [`23-halaman-notifikasi.jpg`](screenshots/23-halaman-notifikasi.jpg), [`27-offline.jpg`](screenshots/27-offline.jpg), [`30-profil-preferensi.jpg`](screenshots/30-profil-preferensi.jpg), [`31-kebijakan-privasi.jpg`](screenshots/31-kebijakan-privasi.jpg), [`32-halaman-404.jpg`](screenshots/32-halaman-404.jpg).

## 16A. SaaS Multi-Tenant & Langganan

- **Organisasi** (`organizations`): nama, slug unik, owner, paket (`starter`/`pro`/`business`), status langganan (`trial`/`active`/`expired`/`suspended`), `trial_ends_at`, `subscription_ends_at`, `requested_plan`/`requested_at`, catatan internal. Tabel `users`, `properties`, `bank_mutations`, `activity_logs` memiliki `organization_id`; `users.is_platform_admin` menandai admin platform.
- **Paket & batas**: Starter Rp 99.000/bln (2 properti, 25 unit), Pro Rp 249.000/bln (10 properti, 200 unit), Bisnis Rp 499.000/bln (50 properti, 1.000 unit). Pembuatan properti/unit (termasuk impor unit) yang melebihi batas paket ditolak dengan pesan yang menyebut paket & batasnya.
- **Isolasi data**:
  - `User::accessiblePropertyIds()` untuk owner dibatasi pada properti dengan `organization_id` miliknya; `canAccessProperty()`/`hasPermissionOn()` menolak properti organisasi lain (403), termasuk notifikasi staf.
  - Staf & akun portal penghuni yang dibuat mewarisi organisasi owner; undangan portal tidak dapat menautkan email milik organisasi lain.
  - Pengaturan rekening bank, daftar staff/penghuni, log aktivitas, mutasi bank, PDF tagihan/kontrak, dan laporan mengikuti organisasi pengguna. Upaya mengakses/mengubah data organisasi lain melalui ID langsung menghasilkan 403/404.
  - Pengaturan identitas situs dipindahkan ke admin platform; owner hanya mengelola rekening bank.
- **Pendaftaran & harga**: `/daftar` (nama bisnis, nama owner, email, kata sandi, paket) membuat organisasi berstatus `trial` 14 hari + owner (`role=manager`, `organization_id`) dan langsung login. `/harga` menjelaskan paket & FAQ.
- **Langganan** (`/manage/langganan`, owner): status, sisa hari, pemakaian vs batas (properti/unit/staf), pilihan paket (POST `/manage/langganan/pilih` mencatat `requested_plan`), tombol **Konfirmasi via WhatsApp**. Aktivasi/perpanjangan dilakukan manual oleh admin platform setelah pembayaran.
- **Middleware `org.active`** pada rute pengelola: bila organisasi kedaluwarsa/ditangguhkan, owner diarahkan ke `/manage/langganan` (hanya rute `manage.subscription.*` yang diizinkan) dan staf mendapat 403. Portal penghuni tetap dapat diakses.
- **Admin platform** (`/platform`, middleware `platform`): daftar & ringkasan organisasi (total/aktif/trial/kedaluwarsa/ditangguhkan/permintaan paket), form kelola organisasi (paket, status, tanggal trial/langganan, catatan, tandai permintaan dipenuhi), tombol **Aktifkan 30 hari**, pengaturan situs platform (`/platform/pengaturan`), dan CRUD artikel SEO. Akun dibuat via `php artisan platform:admin {email} {--name=} {--password=}`; demo: `platform@herakos.test` / `password`. Admin platform tidak dapat mengakses menu pengelola organisasi (403).
- Test: `MultiTenantTest` (7 test) & `SeoArticleTest` (5 test).

> Tangkapan layar: [`50-harga.jpg`](screenshots/50-harga.jpg), [`51-daftar.jpg`](screenshots/51-daftar.jpg), [`52-platform-organisasi.jpg`](screenshots/52-platform-organisasi.jpg), [`54-langganan.jpg`](screenshots/54-langganan.jpg), [`17-pengaturan.jpg`](screenshots/17-pengaturan.jpg).

## 17. Keamanan

- **Notifikasi** hanya dapat dibaca/ditandai oleh pemiliknya (query selalu dibatasi `notifiable_id = user yang login`); service worker tidak menyimpan HTML terautentikasi sehingga tidak ada kebocoran data antar pengguna pada perangkat bersama.
- **Web Push**: kunci privat VAPID hanya disimpan di `.env` server (tidak pernah dikirim ke frontend; hanya public key yang dibagikan). Endpoint & kunci langganan push bersifat rahasia perangkat (disembunyikan dari serialisasi model), langganan terikat pada `user_id` dan hanya dapat dihapus pemiliknya; pengiriman push dibungkus try/catch sehingga kegagalan layanan pihak ketiga tidak memengaruhi keamanan/transaksi.
- **Enkripsi payload QRIS** menggunakan `APP_KEY`; payload tidak pernah diekspos ke non-owner.
- **File privat**: bukti pembayaran & kuitansi pengeluaran di `storage/app/private`, diakses lewat route dengan pengecekan izin properti.
- **Rate limit**: login 10/menit, aktivasi undangan 10/menit, kirim tautan reset & reset kata sandi 6/menit, form publik (pertanyaan 10/menit, booking 12/menit, bayar 10/menit, batal tanpa limit khusus).
- **Reset kata sandi**: token disimpan sebagai hash bcrypt, kedaluwarsa 60 menit, sekali pakai, respons seragam untuk mencegah enumerasi email, dan hanya akun aktif yang dilayani.
- **Otorisasi berlapis**: middleware `role`, pengecekan `AccessService::authorize()` per properti + izin granular, validasi kepemilikan data untuk penghuni. Pengecekan izin dilakukan **sebelum** validasi field pada aksi tulis agar pengguna tanpa izin selalu mendapat 403.
- **Password** di-hash (cast `hashed`); token undangan acak 64 karakter, berlaku 7 hari, dan hanya dapat dipakai sekali.
- **CSRF** Laravel aktif untuk semua form; request Inertia memakai meta `csrf-token`.

## 18. Batasan Saat Ini & Rencana Pengembangan

**Batasan:**
- Tidak ada integrasi payment gateway/QRIS API resmi — QRIS dimodifikasi dari payload statis merchant dan konfirmasi selalu manual.
- WhatsApp hanya berupa tautan `wa.me` (tanpa pengiriman otomatis/API).
- Hanya Rupiah & bahasa Indonesia; tanpa multi-currency/multi-bahasa.
- Laporan berbasis kas (bukan akrual); ekspor PDF membutuhkan ekstensi PHP `dom`/`gd`/`mbstring` (sudah termasuk kebutuhan aplikasi).
- Email (termasuk tautan reset kata sandi & pengingat) membutuhkan mailer yang berfungsi; di lokal dengan `MAIL_MAILER=log` email tidak terkirim nyata.
- Web Push membutuhkan kunci VAPID (`php artisan webpush:vapid --write`) dan koneksi keluar server ke layanan push browser (FCM/Mozilla/Apple/WNS); tanpa VAPID, notifikasi browser hanya muncul saat aplikasi terbuka (polling 45 detik). Mengganti kunci VAPID membuat seluruh langganan push lama tidak valid.
- Dukungan push di iOS hanya untuk PWA yang sudah dipasang ke Layar Utama (iOS 16.4+); di sebagian browser/privat mode, langganan push bisa ditolak.
- PWA membutuhkan HTTPS (service worker tidak aktif di HTTP biasa) dan tidak menyediakan mode edit offline — data pengelolaan tetap membutuhkan koneksi.
- Tanggal sewa dihitung per siklus penuh tanpa prorata.
- Tidak ada SSR Inertia (aset dibangun di lokal, cocok untuk shared hosting).
- Kompatibilitas QRIS dinamis bergantung pada penerbit/dompet — wajib diuji scan nyata sebelum dipakai produksi.

**Sudah tersedia (sebelumnya direncanakan):** reset kata sandi mandiri, ekspor XLSX & PDF server-side, ringkasan arus kas per metode pembayaran, pengingat WhatsApp via tautan `wa.me`, notifikasi in-app + notifikasi browser + Web Push VAPID, PWA installable + halaman offline, tampilan mobile terverifikasi E2E, CI GitHub Actions, code splitting halaman Inertia, perpanjangan sewa online, kuitansi pembayaran PDF, preferensi & perangkat notifikasi push, halaman legal, halaman error kustom, tema email bermerek, embed peta, Dependabot & CodeQL, manajemen deposit & refund check-out, denda keterlambatan otomatis, tiket maintenance dari portal, broadcast pengumuman per properti, impor data awal CSV/XLSX (termasuk riwayat pembayaran/saldo awal), verifikasi dua langkah (2FA) owner & staf, halaman Log Aktivitas, kalender ketersediaan unit, dokumen PDF tagihan & kontrak sewa, rencana cicilan tagihan, rekonsiliasi mutasi bank/QRIS, serta manajemen sesi/perangkat login.

**Belum tercakup (kandidat pengembangan berikutnya):** integrasi API bank/QRIS resmi (rekonsiliasi saat ini berbasis impor mutasi), payment gateway/langganan otomatis (aktivasi SaaS masih manual oleh admin platform), WhatsApp Business API, domain/subdomain kustom per organisasi, dan rekomendasi konten artikel otomatis berbasis AI.

**Ide pengembangan lanjutan:**
- Preferensi notifikasi per pengguna (kategori mana yang dikirim push) dan penjadwalan jam tenang.
- Grafik tren pendapatan/piutang yang lebih interaktif dan ekspor multi-periode.
- Pengiriman WhatsApp otomatis melalui penyedia resmi (opsional) dengan tetap mempertahankan verifikasi manual.
- Audit aksesibilitas (WCAG) dan uji beban.
- Dukungan multi-bahasa dan format tanggal/uang lain.
- Integrasi payment gateway resmi (opsional) dengan tetap mempertahankan verifikasi manual.
