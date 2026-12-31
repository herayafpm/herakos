# Panduan Penggunaan Herakos

Panduan langkah demi langkah memakai Herakos sesuai peran: **Owner**, **Staf**, **Penghuni**, **Admin Platform**, dan **Pengunjung**. Untuk penjelasan konsep & aturan bisnis, lihat [`FITUR.md`](FITUR.md).

## 1. Peran & Halaman Penting

| Peran | Halaman awal setelah login | Fitur utama |
| --- | --- | --- |
| Owner / Manager | `/manage` | Semua fitur organisasi + staf, rekening, QRIS, langganan, audit |
| Staf (per properti) | `/manage` | Operasional / keuangan sesuai preset & izin yang diberikan |
| Penghuni | `/portal` | Tagihan, pembayaran, riwayat pembayaran |
| Admin Platform | `/platform` | Kelola organisasi & langganan, pengaturan situs, artikel SEO |
| Pengunjung | `/` | Cari properti, baca artikel, lihat harga, daftar bisnis, tanya, booking online & bayar DP tanpa akun |

**Akun demo** (hasil `php artisan migrate:fresh --seed`, kata sandi `password`):

| Peran | Email |
| --- | --- |
| Owner | `owner@herakos.test` |
| Staf Operasional (Kos Melati Jaya) | `operasional@herakos.test` |
| Staf Keuangan (Kos Melati Jaya & Griya Asri Kontrakan) | `keuangan@herakos.test` |
| Penghuni (Budi Santoso, Kos Melati Jaya) | `penghuni@herakos.test` |
| Admin Platform | `platform@herakos.test` |

| Halaman | Path |
| --- | --- |
| Website publik | `/` dan `/properti` |
| Masuk / keluar | `/masuk` · tombol **Keluar** di sidebar |
| Aktivasi undangan | `/undangan/{token}` |
| Dashboard pengelola | `/manage` |
| Portal penghuni | `/portal` |
| Profil & ubah kata sandi | `/profil` |

## 2. Masuk, Profil, dan Keluar

![Halaman masuk Herakos](screenshots/05-masuk.jpg)

1. Buka `/masuk`, isi email & kata sandi, lalu klik **Masuk** (centang **Ingat saya** opsional).
2. Owner & staf diarahkan ke `/manage`; penghuni ke `/portal`. Pengguna yang sudah login dan membuka `/masuk` akan langsung diarahkan ke dashboard sesuai perannya.
3. Buka **Profil** di kiri bawah sidebar untuk mengubah nama, email, nomor telepon, atau kata sandi.
4. Klik **Keluar** untuk mengakhiri sesi.

### 2.1 Lupa kata sandi (reset mandiri)

![Halaman lupa kata sandi](screenshots/05b-lupa-sandi.jpg)

1. Dari halaman masuk, klik **Lupa kata sandi?** (atau buka `/lupa-sandi`).
2. Masukkan email akun Anda → klik **Kirim tautan reset**. Demi keamanan, pesan konfirmasi selalu sama apakah email terdaftar atau tidak; hanya akun **aktif** yang benar-benar dikirimi tautan.
3. Buka email dari Herakos (periksa juga folder Spam/Promosi). Tautan berlaku **60 menit** dan hanya dapat dipakai **sekali**. Di lingkungan lokal dengan `MAIL_MAILER=log`, tautan tercatat di `storage/logs/laravel.log`.
4. Pada halaman **Buat kata sandi baru**, isi kata sandi baru minimal 8 karakter dan ulangi → klik **Simpan kata sandi baru**.
5. Anda diarahkan ke halaman masuk dengan pesan berhasil; masuk memakai kata sandi baru.
6. Jika tautan sudah kedaluwarsa/dipakai, halaman akan menampilkan **Tautan reset tidak valid** — klik **Minta tautan baru**. Akun staf/penghuni yang **belum aktif** tidak dapat direset; minta owner mengirim ulang undangan aktivasi.

### 2.2 Notifikasi (lonceng in-app & notifikasi browser)

![Notifikasi in-app di dashboard](screenshots/22-notifikasi.jpg)

1. Setelah masuk, **ikon lonceng** di kanan atas header (dashboard maupun portal) menampilkan **badge merah** berisi jumlah notifikasi yang belum dibaca.
2. Klik lonceng untuk membuka daftar notifikasi terbaru. Setiap item menampilkan judul, ringkasan, dan waktu; klik item untuk menandai sudah dibaca sekaligus membuka halaman terkait (mis. booking, pembayaran, prospek, atau tagihan).
3. Gunakan **Tandai semua dibaca** untuk membersihkan badge sekaligus, atau **Lihat semua notifikasi** untuk membuka halaman `/notifikasi` (daftar lengkap dengan paginasi).

![Halaman daftar notifikasi](screenshots/23-halaman-notifikasi.jpg)

4. **Notifikasi apa saja yang muncul?**
   - Owner/staf: booking baru masuk, bukti DP booking menunggu verifikasi, bukti pembayaran tagihan menunggu verifikasi (sesuai izin), dan pesan/prospek baru dari website.
   - Penghuni/tamu terdaftar: pembayaran diverifikasi/ditolak, tagihan baru, pengingat tagihan, booking terkonfirmasi menjadi kontrak, kontrak berakhir.
5. **Aktifkan notifikasi browser / Web Push** (opsional, perlu HTTPS/localhost): buka lonceng → klik **Aktifkan notifikasi (termasuk saat app tertutup)** → pilih **Izinkan** pada dialog browser.
   - Jika server sudah dikonfigurasi VAPID, perangkat berlangganan **Web Push** sehingga notifikasi sistem tetap masuk **walau aplikasi/PWA sedang tertutup**; status berubah menjadi **"Notifikasi browser & push aktif"** dengan tombol **Matikan push** untuk berhenti berlangganan di perangkat ini.
   - Jika VAPID belum dikonfigurasi, tombol menjadi **Aktifkan notifikasi browser**; notifikasi sistem hanya muncul selama aplikasi terbuka (dicek tiap ±45 detik).
   - Klik notifikasi untuk membuka halaman terkait. Di iPhone/iPad, Web Push hanya berfungsi bila Herakos sudah dipasang ke Layar Utama (iOS 16.4+).
6. Notifikasi in-app tetap tersimpan meskipun Anda tidak mengaktifkan notifikasi browser/push. Notifikasi hanya terlihat oleh akun yang bersangkutan.
7. **Preferensi kategori push**: buka **Profil** → bagian **Preferensi notifikasi push** → centang kategori yang ingin dikirim sebagai push (Booking & perpanjangan sewa, Pembayaran & verifikasi, Tagihan & pengingat, Pesan & prospek, Akun & keamanan) → **Simpan preferensi**. Notifikasi in-app & email tetap tercatat meski push kategori dimatikan.
8. **Perangkat & uji push**: buka **Lihat semua notifikasi** (`/notifikasi`) → kartu **Notifikasi Web Push** menampilkan perangkat yang berlangganan (bisa dihapus) dan tombol **Kirim notifikasi uji** untuk memastikan notifikasi masuk ke perangkat Anda.

> Tangkapan layar preferensi: [`30-profil-preferensi.jpg`](screenshots/30-profil-preferensi.jpg).

### 2.3 Memasang aplikasi Herakos (PWA) & mode offline

Herakos dapat dipasang sebagai aplikasi di Android/desktop (Chrome/Edge) dan iOS (Safari), lalu dibuka tanpa address bar seperti aplikasi biasa.

1. **Android/desktop (Chrome/Edge):** buka website Herakos → klik tombol **Pasang aplikasi** di header (muncul bila browser mengizinkan) → konfirmasi **Install/Pasang**. Di dashboard/portal, tombol **Pasang aplikasi** juga muncul di header saat tersedia.
2. **iOS/iPadOS (Safari):** buka website → tombol **Bagikan** → **Tambah ke Layar Utama** → **Tambah**.
3. Setelah terpasang, ikon **Herakos** muncul di layar utama; pintasan (shortcut) **Cari Properti** dan **Masuk** tersedia saat menekan lama ikon aplikasi.
4. **Saat offline** (tidak ada internet), membuka halaman akan menampilkan layar **"Anda sedang offline"** dengan tombol **Coba lagi**. Halaman publik yang asetnya sudah tersimpan dapat dibuka kembali; halaman dashboard, tagihan, dan pembayaran membutuhkan koneksi karena datanya tidak di-cache demi keamanan.
5. Jika tombol **Pasang aplikasi** tidak muncul: pastikan situs diakses lewat **HTTPS** (atau `localhost` saat pengembangan), gunakan Chrome/Edge terbaru, dan belum pernah memasang aplikasi; di iPhone gunakan langkah Safari di atas.

| Dashboard di ponsel | Halaman offline PWA |
| --- | --- |
| <img src="screenshots/24-mobile-dashboard.jpg" alt="Dashboard Herakos di ponsel" width="260"> | <img src="screenshots/27-offline.jpg" alt="Halaman offline Herakos" width="260"> |

### 2.4 Verifikasi dua langkah (2FA) untuk owner & staf

1. Masuk sebagai owner → buka **Profil** → gulir ke kartu **Verifikasi dua langkah (2FA)** → klik **Aktifkan verifikasi dua langkah**.
2. Pindai **kode QR** dengan aplikasi autentikator (Google Authenticator, Authy, Microsoft Authenticator, 1Password, dsb.). Bila tidak bisa memindai, salin **kunci manual** yang tampil.
3. Masukkan **kode 6 digit** dari aplikasi autentikator → klik **Verifikasi & aktifkan 2FA**.
4. **Simpan 8 kode pemulihan** yang tampil (hanya ditampilkan sekali). Setiap kode dapat dipakai satu kali bila Anda kehilangan akses ke aplikasi autentikator.
5. Saat masuk berikutnya, setelah email & kata sandi benar Anda dibawa ke halaman **Verifikasi dua langkah** dan diminta kode 6 digit atau kode pemulihan (format `XXXXX-XXXXX`).
6. Di kartu 2FA bagian Profil Anda dapat **membuat ulang kode pemulihan** (perlu kata sandi saat ini) atau **menonaktifkan 2FA** (perlu kata sandi + kode autentikator/pemulihan).

> Kehilangan ponsel dan kode pemulihan? Minta bantuan pemilik server untuk mereset kolom 2FA pengguna di database, atau siapkan lebih dari satu kode pemulihan di tempat aman. Verifikasi dua langkah tersedia untuk akun **owner** dan **staf**; akun penghuni portal tidak memakai 2FA.

### 2.5 Mengelola perangkat & sesi login

![Kartu perangkat dan sesi login di Profil](screenshots/45-profil-sesi.jpg)

1. Buka **Profil** → gulir ke kartu **Perangkat & sesi login**.
2. Setiap sesi menampilkan perangkat/browser (mis. *Chrome di Windows*), alamat IP, waktu terakhir aktif, dan penanda **Sesi ini** untuk perangkat yang sedang Anda pakai.
3. Klik **Keluarkan** pada perangkat yang tidak Anda kenali, atau **Keluarkan semua perangkat lain** untuk mengakhiri semua sesi selain sesi ini. Perangkat tersebut harus masuk kembali.
4. Mengganti kata sandi di kartu **Ubah kata sandi** juga otomatis mengeluarkan semua sesi perangkat lain.
5. Bila server memakai driver sesi selain `database`, kartu menampilkan informasi bahwa fitur memerlukan `SESSION_DRIVER=database`.

---

## 3. Panduan Owner

### 3.1 Mengatur rekening bank (identitas situs dikelola admin platform)

![Pengaturan rekening bank](screenshots/17-pengaturan.jpg)

1. Buka **Pengaturan** (hanya owner). Identitas situs (nama brand, tagline, deskripsi, nomor WhatsApp utama, alamat, footer) kini dikelola **admin platform** melalui `/platform/pengaturan`; owner melihat informasi tersebut dan tidak dapat mengubahnya dari sini.
2. Di panel **Rekening bank resmi**, pilih properti → **+ Rekening** → isi nama bank, nomor rekening, atas nama → simpan. Rekening dapat dinonaktifkan/diaktifkan, diubah, atau dihapus. Hanya rekening **aktif** milik properti di organisasi Anda yang tampil ke publik dan di halaman pembayaran.

### 3.2 Menambah properti

1. Buka **Properti → + Tambah properti** (atau `/manage/properti/baru`).
2. Lengkapi **Nama properti**, **Jenis** (Kos / Kontrakan / Kos & Kontrakan), **Deskripsi**, **Alamat lengkap**, **Kota/Kabupaten**, **Provinsi**, **Kode pos**, **WhatsApp** (kosongkan untuk memakai nomor utama di Pengaturan), **Latitude/Longitude** (opsional, untuk tombol peta), dan **Urutan tampil**.
3. Unggah **Sampul (cover)** dan **Foto tambahan** (maks. 8; JPG/PNG/WebP maks. 4 MB per file).
4. Bagian **Publikasi & booking**:
   - centang **Tampilkan di website publik** agar properti muncul di katalog;
   - centang **Aktifkan booking online** agar tombol booking tampil;
   - atur **Batas waktu pembayaran DP (menit)** (5–10.080, default 60);
   - pilih **Tipe DP**: nominal tetap (**fixed**) atau persentase (**percent**) dari sewa periode pertama, lalu isi nilainya.
   - bagian **Denda keterlambatan** (opsional): pilih **Tanpa denda**, **Nominal tetap (Rp)**, atau **Persentase dari nilai sewa (%)**, isi nilainya dan **masa tenggang** (0–90 hari). Denda diterapkan otomatis oleh scheduler harian `fees:apply` (01:30) satu kali per tagihan yang melewati jatuh tempo + tenggang.
5. Klik **Simpan & lanjut tambah unit** (saat membuat baru) atau **Simpan perubahan** (saat mengedit).
6. Setelah tersimpan, buka tab **Unit** (menu Unit) untuk menambah kamar/rumah dan atur **Fasilitas properti** melalui halaman edit properti.

> Menghapus properti hanya dapat dilakukan owner. Data yang sudah memiliki kontrak/tagihan sebaiknya dinonaktifkan (unpublish) daripada dihapus.

### 3.3 Mengelola unit

1. Buka menu **Unit**, gunakan filter properti di kanan atas bila perlu.
2. Klik **+ Tambah unit** (atau **Tambah unit**): pilih properti, isi nama unit (mis. "Kamar A1"), tipe sewa (**Per kamar** / **Rumah utuh**), siklus tagihan (**Bulanan** / **Tahunan**), harga, deposit, luas, kapasitas, deskripsi, fasilitas, dan **status operasional**:
   - **Aktif** — dapat disewakan & dibooking;
   - **Maintenance** — tidak bisa dibooking, tetap terhitung sebagai unit;
   - **Nonaktif** — tidak dipakai.
3. Kolom **Status hunian** dihitung otomatis dari kontrak aktif dan booking yang masih berlaku (bukan dari status operasional).

### 3.4 Mengundang staf & mengatur izin

![Kelola staf dan penugasan](screenshots/16-staf.jpg)

1. Buka **Staf → + Tambah staf**.
2. Isi nama, email, nomor WhatsApp.
3. Pada **Penugasan properti & izin**, tambahkan properti yang dikelola, pilih **preset**:
   - **Admin Properti** — seluruh izin operasional & keuangan pada properti tersebut;
   - **Operasional** — unit, penghuni, kontrak, booking (lihat/kelola, tanpa verifikasi pembayaran), prospek, laporan dasar;
   - **Keuangan** — booking (lihat & verifikasi DP), tagihan, verifikasi pembayaran, catat pembayaran manual, pengeluaran, laporan keuangan.
4. Sesuaikan toggle izin granular bila perlu, lalu simpan.
5. Sistem membuat akun staf dan mengirim tautan aktivasi (berlaku 7 hari). **Tautan undangan juga muncul di kotak biru di atas halaman** — salin dan kirim manual via WhatsApp bila email belum dikonfigurasi (mailer `log`).
6. Staf membuka tautan `/undangan/{token}`, membuat kata sandi, lalu bisa masuk.
7. Gunakan **Edit & izin** untuk mengubah penugasan, **Kirim ulang** untuk mengirim ulang undangan yang kedaluwarsa, atau **Hapus** untuk mencabut akses staf.

> Hanya owner yang dapat mengelola staf. Staf yang mencoba membuka `/manage/staf`, `/manage/qris`, `/manage/pengaturan`, atau `/manage/properti/baru` akan dikembalikan ke dashboard.

### 3.5 Menyiapkan QRIS dinamis

![Kelola QRIS dinamis](screenshots/15-qris.jpg)

1. Buka **QRIS** (hanya owner). Setiap properti dapat memiliki satu QRIS statis merchant.
2. Pada kartu properti, klik **Perbarui QRIS** (atau tombol tambah bila belum ada).
3. Isi dengan salah satu cara:
   - **Unggah gambar QRIS statis** dari bank/PJP (JPG/PNG/WebP) — gambar dibaca otomatis di browser memakai `jsqr`; atau
   - **Tempel payload QRIS** (string TLV) secara utuh.
4. Setelah payload terbaca, periksa informasi merchant (nama, kota, NMID) → simpan. Server memvalidasi struktur TLV + CRC16 sebelum menyimpan payload dalam bentuk terenkripsi.
5. Gunakan panel **Preview QRIS dinamis**: masukkan nominal (mis. `1000000`) → **Preview** → QR dinamis tampil dengan nominal terisi otomatis. **Uji scan dengan aplikasi dompet/bank** memakai nominal kecil sebelum mengaktifkan.
6. **Nonaktifkan/Aktifkan** kapan saja; **Hapus** untuk menghapus QRIS properti.
7. Pembayaran masuk tetap diverifikasi manual oleh staf — tidak ada settlement otomatis. Bila QRIS tidak aktif, pembayar memakai transfer bank.

> Jangan memakai QRIS milik orang lain. Kompatibilitas QRIS dinamis berbeda antar penerbit/dompet — selalu lakukan uji scan nyata. Jangan mengganti `APP_KEY` setelah QRIS tersimpan.

### 3.6 Menambah penghuni & kontrak

1. **Penghuni → + Tambah penghuni**: pilih properti asal, isi nama, email, nomor WhatsApp, NIK, alamat asal, kontak darurat, catatan → simpan.
2. Klik ikon **Undang ke portal** pada baris penghuni untuk membuat akun portal dan mengirim tautan aktivasi (tautan juga muncul di flash). Penghuni yang sudah aktif ditandai **Aktif**.
3. **Kontrak → + Buat kontrak**: pilih properti, unit, penghuni, tanggal mulai, tanggal akhir (opsional), siklus & harga sewa, deposit, catatan → simpan. Sistem menolak kontrak yang tumpang tindih pada unit yang sama.
4. Buka **Detail kontrak** untuk melihat tagihan terkait. Tombol **Akhiri kontrak** mengisi tanggal akhir = hari ini, mengubah status menjadi `ended`, dan membatalkan tagihan belum dibayar yang periodenya dimulai setelah hari ini.

> Kontrak juga dapat terbentuk otomatis dari **check-in booking** (lihat 3.7). Penghuni dengan email yang sama akan ditautkan.

### 3.7 Menangani booking online

![Daftar booking online](screenshots/09-booking.jpg)

1. Buka **Booking**. Gunakan pencarian (kode booking, nama, email, nomor HP) dan filter properti/status.
2. Setiap kartu menampilkan status, data tamu, properti & unit, tanggal sewa, total sewa, DP, sisa saat check-in, batas bayar, catatan, serta tautan **Halaman tamu** dan **WhatsApp**.
3. Untuk booking `waiting_verification`: periksa **Pembayaran DP** di kartu tersebut atau buka menu **Pembayaran** → lihat **Bukti** → klik **Verifikasi** (booking menjadi `confirmed`) atau **Tolak** dengan alasan (booking menjadi `rejected`, slot dilepas, email dikirim ke tamu).
4. **Batalkan** untuk membatalkan booking (`pending_payment`/`confirmed`) dengan alasan.
5. **Check-in / konversi** tersedia untuk booking `confirmed` ketika `start_date <= hari ini`. Aksi ini membuat/menautkan penghuni, membuat kontrak, membuat tagihan periode pertama, mengalokasikan DP terverifikasi ke tagihan tersebut, dan mengubah booking menjadi `converted`.
6. Booking `pending_payment` yang melewati batas waktu otomatis menjadi `expired` (scheduler tiap 5 menit; tamu juga melihat status kedaluwarsa saat membuka halaman booking).

### 3.8 Mengelola tagihan

![Daftar tagihan](screenshots/10-tagihan.jpg)

1. Buka **Tagihan** untuk melihat ringkasan total piutang, piutang terlambat, jumlah tagihan, serta daftar tagihan (cari/filter properti & status).
2. Klik **Generate tagihan** untuk membuat tagihan periode berikutnya secara manual (aturan H-7 bulanan / H-30 tahunan; aman diulang).
3. Buka detail tagihan (klik nomor tagihan) untuk:
   - melihat rincian periode, jatuh tempo, sisa pembayaran, dan riwayat pembayaran; bila tagihan sudah dikenai denda, tampil rincian **Biaya sewa + Denda keterlambatan = Total tagihan** (total inilah yang menjadi dasar sisa pembayaran dan QRIS dinamis);
   - **Verifikasi/Tolak** pembayaran pending;
   - **Catat pembayaran** manual (nominal, metode tunai/transfer/QRIS, tanggal bayar, catatan, bukti opsional) — langsung tercatat terverifikasi;
   - **Ingatkan via WhatsApp** — membuka WhatsApp (`wa.me`) dengan pesan pengingat siap kirim berisi nama penghuni, nomor tagihan, properti/unit, sisa tagihan, dan status jatuh tempo (tersedia juga sebagai tautan di daftar tagihan, khusus tagihan belum lunas yang penghuninya punya nomor telepon);
   - **Cetak** tagihan;
   - **Unduh PDF** — mengunduh invoice/tagihan resmi dalam format PDF (rincian biaya sewa, denda, total, pembayaran, cicilan, dan rekening pembayaran);
   - **Batalkan tagihan ini** (hanya jika belum ada pembayaran terverifikasi).

![Detail tagihan dan verifikasi pembayaran](screenshots/11-detail-tagihan.jpg)

### 3.9 Memverifikasi pembayaran

![Daftar pembayaran](screenshots/12-pembayaran.jpg)

1. Buka **Pembayaran**; gunakan filter properti/status (**Menunggu verifikasi**, **Terverifikasi**, **Ditolak**).
2. Klik **Bukti** untuk membuka file bukti di tab baru (disimpan privat, hanya bisa diakses pengguna berizin).
3. Cocokkan nominal, tanggal, dan tujuan transfer dengan mutasi rekening/riwayat QRIS.
4. Klik **Verifikasi** (pembayaran `verified`, status tagihan/booking diperbarui, email dikirim) atau **Tolak** dengan alasan (pengguna dapat mengunggah bukti baru).
5. Pembayaran yang sudah diverifikasi/ditolak tidak dapat diproses ulang.

> Staf dengan izin `payments.record` dapat mencatat pembayaran manual dari detail tagihan. Staf **Operasional** hanya dapat melihat daftar & bukti pembayaran properti yang ditugaskan (read-only, tanpa tombol aksi).

### 3.10 Mencatat pengeluaran

![Daftar pengeluaran](screenshots/13-pengeluaran.jpg)

1. Buka **Pengeluaran**.
2. Klik **+ Kategori baru** bila perlu menambah kategori (mis. "Perawatan AC").
3. Klik **+ Catat pengeluaran**: pilih properti, kategori, tanggal, nominal, deskripsi, bukti opsional (JPG/PNG/PDF maks. 5 MB) → simpan.
4. Filter berdasarkan properti, kategori, dan rentang tanggal; klik ikon pensil untuk mengedit atau tempat sampah untuk menghapus.

### 3.11 Membaca & mengekspor laporan

![Laporan keuangan](screenshots/14-laporan.jpg)

1. Buka **Laporan**. Atur **Dari tanggal**, **Sampai tanggal**, dan **Properti** (atau semua properti yang dapat diakses) → **Tampilkan**.
2. Tab **Keuangan** menampilkan kartu ringkasan (pemasukan kas, pengeluaran, laba-rugi kas, piutang belum lunas, DP booking diterima, pendapatan sewa, pembayaran menunggu verifikasi, total piutang), arus kas bulanan, pemasukan per metode, rincian pemasukan, pengeluaran per kategori, daftar piutang & umur tunggakan, dan rincian pengeluaran.
3. Tab **Hunian & Booking** menampilkan tabel hunian per properti (total/aktif/terisi/tersedia/maintenance/nonaktif/%), ringkasan booking per status, dan daftar booking pada periode.
4. Tab **Audit Staf** (owner) menampilkan log aktivitas: waktu, pengguna, properti, dan deskripsi aksi.
5. Pada baris **Ekspor laporan**, pilih format yang diinginkan:
   - **CSV (kompatibel Excel)** — delimiter `;` dengan BOM UTF-8;
   - **Excel (.xlsx)** — berkas Excel asli dengan judul & header tebal;
   - **PDF (siap cetak)** — dokumen A4 yang dirender server.
6. Klik salah satu tombol bagian: **Ringkasan** (metrik utama, arus kas bulanan, pemasukan per metode + porsi, pengeluaran per kategori, umur tunggakan), **Pemasukan**, **Pengeluaran**, **Piutang**, atau **Hunian & Booking**. Laporan diunduh sesuai filter periode & properti yang sedang aktif.
7. Tombol **Cetak** di kanan atas tetap membuka dialog cetak browser (bisa disimpan sebagai PDF).

> Ingat: laporan berbasis kas. DP dihitung sekali saat diterima; saat DP dialokasikan ke tagihan pertama, nilainya tidak dihitung lagi sebagai pemasukan sewa.

### 3.12 Menindaklanjuti prospek (inquiry)

1. Buka **Prospek** untuk melihat pertanyaan dari form "Tanya / ingin survei" di halaman properti.
2. Ubah status: **Baru → Sudah dihubungi → Selesai**.
3. Klik **WhatsApp** untuk membuka chat dengan template pesan; hapus prospek bila tidak relevan.

### 3.13 Profil & keamanan akun

Buka **Profil** (sidebar kiri bawah). Ubah nama, email, nomor telepon, atau kata sandi (minimal 8 karakter, masukkan kata sandi saat ini). Gunakan kata sandi kuat dan jangan bagikan akun owner. Di halaman yang sama tersedia **Preferensi notifikasi push** per kategori.

### 3.14 Meninjau pengajuan perpanjangan sewa

![Pengajuan perpanjangan sewa di menu Kontrak](screenshots/29-manage-perpanjangan.jpg)

1. Buka menu **Kontrak**. Bila ada pengajuan perpanjangan yang menunggu, kartu kuning **Pengajuan perpanjangan sewa** tampil di atas daftar kontrak (juga muncul notifikasi di lonceng).
2. Periksa nama penghuni, properti · unit, tanggal berakhir saat ini, usulan periode baru, durasi, total sewa, dan catatan penghuni.
3. Klik **Setujui** untuk memperpanjang kontrak: tanggal berakhir kontrak diperpanjang, **satu tagihan untuk setiap periode baru dibuat otomatis**, dan penghuni menerima notifikasi. Sistem menolak persetujuan bila unit sudah dibooking/dikontrak pihak lain pada periode tersebut.
4. Klik **Tolak** untuk menolak (boleh isi alasan) — tanggal berakhir kontrak tidak berubah dan penghuni menerima alasan penolakan.
5. Tombol hanya tersedia bagi owner atau staf dengan izin `tenancies.manage` pada properti tersebut. Klik **Kontrak PDF** di header detail kontrak untuk mengunduh Surat Perjanjian Sewa dalam format PDF.

### 3.15 Menyelesaikan deposit & check-out

![Kartu deposit dan check-out di detail kontrak](screenshots/37-kontrak-deposit.jpg)

1. Buka **Kontrak** → pilih kontrak yang sudah berakhir (**Akhiri kontrak** bila belum).
2. Pada kartu **Deposit & check-out** di detail kontrak, klik **Selesaikan deposit**.
3. Isi **Potongan deposit (Rp)** — 0 bila tidak ada potongan, atau nominal untuk tunggakan/kerusakan/pembersihan (tidak boleh melebihi deposit). Ringkasan **Dikembalikan** dihitung otomatis.
4. Tambahkan **Catatan** (opsional) lalu klik **Selesaikan deposit**. Dana yang perlu dikembalikan ke penghuni tetap dilakukan manual (tunai/transfer); aplikasi mencatat rinciannya, mengirim notifikasi ke penghuni, dan menyimpan audit log.
5. Deposit hanya dapat diselesaikan sekali dan hanya setelah kontrak berstatus berakhir.

### 3.16 Menindaklanjuti laporan kerusakan & mengirim pengumuman

![Daftar laporan kerusakan](screenshots/33-manage-laporan-kerusakan.jpg)

**Laporan kerusakan** (menu **Laporan Kerusakan**, butuh izin `maintenance.manage` — preset Operasional/Admin Properti atau owner):
1. Lihat ringkasan jumlah laporan Baru/Diproses/Selesai dan filter properti/status.
2. Klik **Tinjau** pada laporan → pilih status (**Baru**, **Diproses**, **Selesai**, **Ditolak**) dan tulis catatan untuk penghuni. Alasan wajib diisi bila memilih **Ditolak**.
3. Simpan; penghuni menerima notifikasi perubahan status beserta catatan pengelola.

**Pengumuman** (menu **Pengumuman**, butuh izin `tenants.manage`):
1. Pilih properti, tulis **Judul** dan **Isi pengumuman**, lalu klik **Kirim pengumuman**.
2. Semua penghuni dengan kontrak aktif di properti tersebut langsung melihat pengumuman di portal dan menerima notifikasi (email, in-app, Web Push sesuai preferensi).
3. Riwayat pengumuman tampil di kanan; klik ikon tempat sampah untuk menghapusnya dari portal.

### 3.17 Mengimpor data awal (Unit, Penghuni, Kontrak)

![Halaman impor data awal](screenshots/40-impor-data.jpg)

1. Buka menu **Impor Data** (`/manage/impor`, khusus owner). Pilih kartu jenis data: **Unit**, **Penghuni**, **Kontrak**, atau **Pembayaran / Saldo Awal**.
2. Unduh **Template CSV** atau **Template XLSX**, lalu isi satu baris per data tanpa mengubah baris header. Keterangan tiap kolom dan contohnya tampil di tabel **Format kolom** di kanan.
3. Unggah berkas (CSV/XLSX, maks. 5 MB, maks. 2.000 baris) → klik **Impor Unit/Penghuni/Kontrak**.
4. Ringkasan hasil menampilkan jumlah baris, berhasil diimpor, dan dilewati; tabel **Rincian baris yang dilewati** menunjukkan nomor baris dan penyebabnya. Perbaiki baris tersebut lalu unggah ulang hanya baris yang gagal.
5. Urutan yang disarankan: pastikan **Properti** sudah ada → impor **Unit** → impor **Penghuni** → impor **Kontrak** → impor **Pembayaran / Saldo Awal**.
6. Kontrak aktif yang berhasil diimpor otomatis membuat tagihan pertama; kontrak yang bentrok dengan kontrak aktif lain pada unit yang sama akan dilewati. Impor tidak mengirim email/notifikasi; kirim undangan portal penghuni secara terpisah dari menu **Penghuni**.
7. **Pembayaran / Saldo Awal**: isi `properti`, `nomor_tagihan` (nomor tagihan yang sudah ada), `tanggal_bayar` (boleh dengan jam `HH:MM`), `nominal`, serta opsional `metode`, `status` (`verified` default / `pending`), `cicilan_ke` (untuk tagihan bercicilan), `referensi`, dan `catatan`. Pembayaran `verified` langsung mengurangi sisa tagihan; nominal tidak boleh melebihi sisa tagihan/cicilan, dan tagihan yang sudah lunas/dibatalkan atau masih punya pembayaran pending akan dilewati.

> Tips: gunakan nama atau slug properti yang sama persis dengan data di Herakos; angka boleh ditulis `1.500.000` atau `1500000`; tanggal `YYYY-MM-DD` atau `DD/MM/YYYY`.

### 3.18 Membuat rencana cicilan tagihan

![Rencana cicilan di detail tagihan pengelola](screenshots/43-manage-cicilan.jpg)

1. Buka detail tagihan yang belum lunas (menu **Tagihan** → klik nomor tagihan).
2. Pada kartu **Rencana cicilan** di kanan, klik **Buat rencana cicilan**.
3. Isi **Jumlah cicilan** (2–12) dan **Jatuh tempo cicilan pertama** → periksa perkiraan nominal per cicilan → klik **Buat rencana cicilan**.
4. Sistem membagi **sisa tagihan** secara merata (selisih pembulatan masuk ke cicilan terakhir) dan membuat jadwal bulanan. Penghuni menerima notifikasi rencana cicilan.
5. Penghuni membayar tiap cicilan dari portal (lihat panduan penghuni). Anda juga dapat mencatat pembayaran manual: pada modal **Catat pembayaran**, pilih **Cicilan** lalu isi nominal (maksimal sisa cicilan terpilih).
6. Klik **Hapus rencana** untuk mengembalikan tagihan ke pembayaran penuh — hanya bisa bila belum ada pembayaran pending/terverifikasi pada cicilan.

> Bila tagihan dikenai denda keterlambatan otomatis, nilai denda ditambahkan ke cicilan terakhir yang belum lunas.

### 3.19 Merekonsiliasi mutasi bank & QRIS

![Halaman rekonsiliasi mutasi bank dan QRIS](screenshots/44-manage-rekonsiliasi.jpg)

1. Buka menu **Rekonsiliasi** (owner atau staf dengan izin `payments.verify`, `payments.record`, atau `invoices.manage`).
2. Unduh **Template CSV** atau **Template XLSX**; kolom wajib `tanggal` dan `nominal`; kolom opsional `keterangan`, `referensi`, `bank`, `metode`, `properti`. Isi satu baris per mutasi **masuk** (nominal > 0).
3. Unggah berkas → klik **Impor & cocokkan otomatis**. Ringkasan menampilkan jumlah baris, berhasil diimpor, otomatis tercocokkan, dan baris yang dilewati beserta alasannya.
4. Sistem mencocokkan tagihan/cicilan yang sisanya **sama persis** dengan nominal mutasi:
   - bila ada bukti pembayaran pending dengan nominal sama, bukti itu yang diverifikasi;
   - bila tidak ada, dibuat pembayaran terverifikasi dengan catatan "Rekonsiliasi mutasi" dan penghuni menerima notifikasi.
5. Bila ada beberapa tagihan dengan sisa yang sama, sebutkan **nomor tagihan** atau **nama penghuni** pada keterangan mutasi agar pencocokan otomatis memilih yang tepat. Bila tetap ambigu, mutasi berstatus **Belum cocok** dengan panel **Saran tagihan**; perbaiki tagihan atau catat pembayaran manual di detail tagihan, lalu klik **Cocokkan otomatis** untuk mencoba lagi.
6. Mutasi yang tidak relevan (mis. setoran lain) dapat ditandai **Abaikan**. Gunakan tombol **Cocokkan semua otomatis** di kanan atas untuk mencoba ulang seluruh mutasi yang belum cocok.

### 3.20 Menelusuri Log Aktivitas (khusus owner)

![Halaman Log Aktivitas](screenshots/46-log-aktivitas.jpg)

1. Buka menu **Log Aktivitas** (`/manage/log-aktivitas`). Halaman menampilkan 30 aktivitas terbaru per halaman: waktu, pengguna, aksi, deskripsi, subjek, properti, IP, dan jumlah perubahan.
2. Gunakan filter **Pengguna**, **Aksi**, **Properti**, **Dari/Sampai tanggal**, dan **Kata kunci** (mis. nomor tagihan atau kata "pembayaran") lalu klik **Terapkan filter**.
3. Klik **N perubahan** pada kolom Perubahan untuk melihat detail data yang dicatat (mis. nominal, ID tagihan, status). Klik **Reset** untuk menghapus filter.
4. Halaman ini hanya dapat diakses owner; staf yang membuka URL akan diarahkan ke dashboard.

### 3.21 Melihat Kalender Ketersediaan Unit

![Kalender ketersediaan unit](screenshots/47-kalender-ketersediaan.jpg)

1. Buka menu **Kalender** (`/manage/kalender`). Ringkasan di atas menampilkan total unit, unit kosong sebulan penuh, unit dengan kontrak aktif, unit dengan booking, dan unit perawatan.
2. Gunakan tombol **Sebelumnya/Berikutnya**, kolom **Bulan**, atau filter **Properti** untuk berpindah periode/properti.
3. Setiap kartu unit menampilkan strip tanggal 1 s.d. akhir bulan: **hijau** = kontrak aktif, **biru** = booking yang menahan slot, **kuning** = perawatan, **abu-abu** = unit nonaktif, **putih** = kosong. Hari ini ditandai ring/header emerald dan angka hari ini yang terisi ditampilkan di bawah nama unit.
4. Klik chip event di bawah strip (mis. nama penghuni/tamu) untuk membuka detail kontrak atau halaman booking terkait.
5. Staf hanya melihat unit pada properti yang ditugaskan dan sesuai izinnya (`units.manage`, `tenancies.manage`, `bookings.view`, atau `bookings.manage`).

---

## 4. Panduan Staf

Staf hanya melihat menu & data properti yang ditugaskan. Menu yang tidak menjadi izinnya tidak muncul; akses langsung ke URL terlarang menghasilkan 403 atau diarahkan kembali ke dashboard.

| Tugas | Admin Properti | Operasional | Keuangan |
| --- | :---: | :---: | :---: |
| Edit data properti | ✅ | ✅ | — |
| Kelola unit | ✅ | ✅ | — |
| Kelola penghuni & undangan portal | ✅ | ✅ | — |
| Kelola kontrak & akhiri kontrak | ✅ | ✅ | — |
| Lihat & kelola booking | ✅ | ✅ | Lihat saja |
| Verifikasi DP booking | ✅ | — | ✅ |
| Kelola prospek | ✅ | ✅ | — |
| Lihat & kelola tagihan | ✅ | — | ✅ |
| Verifikasi/tolak pembayaran | ✅ | — | ✅ |
| Catat pembayaran manual | ✅ | — | ✅ |
| Kelola pengeluaran | ✅ | — | ✅ |
| Laporan dasar (hunian/booking) | ✅ | ✅ | ✅ |
| Laporan keuangan & laba-rugi | ✅ | — | ✅ |
| Staf, QRIS, pengaturan, rekening, audit | — | — | — |

**Langkah umum staf:**
1. Masuk di `/masuk` dengan email undangan → buat kata sandi → login.
2. Selesaikan tugas harian dari dashboard: kotak kuning **pembayaran menunggu verifikasi** (jika berizin) dan **booking menunggu verifikasi DP**, tautan cepat ke antrean.
3. Bila menerima booking baru, hubungi tamu via **WhatsApp** bila perlu, verifikasi bukti DP, lalu lakukan **check-in** pada hari mulai sewa.
4. Bila ada bukti pembayaran masuk, periksa bukti dan mutasi sebelum **Verifikasi**.
5. Bila ada kerusakan unit, ubah status unit menjadi **Maintenance** dan catat perbaikannya di **Pengeluaran**.

> Staf tidak dapat mengubah rekening, QRIS, pengaturan situs, atau mengelola staf — hubungi owner untuk perubahan tersebut.

---

## 5. Panduan Penghuni

### 5.1 Aktivasi akun portal
1. Buka tautan undangan dari email/WhatsApp: `/undangan/{token}` (berlaku 7 hari, sekali pakai).
2. Buat kata sandi (minimal 8 karakter) → **Aktifkan akun**.
3. Masuk di `/masuk`; Anda akan diarahkan ke `/portal`.

### 5.2 Melihat ringkasan & tagihan

![Portal penghuni](screenshots/18-portal.jpg)

- **Dashboard** menampilkan total belum dibayar, tagihan terlambat, pembayaran menunggu verifikasi, total sudah dibayar, info kontrak aktif, tagihan terbaru, dan pembayaran terbaru.
- Menu **Tagihan** menampilkan seluruh tagihan beserta status: **Lunas**, **Belum bayar**, **Terlambat**, atau penanda **Menunggu verifikasi**.
- Klik **Detail** pada tagihan untuk melihat rincian periode, jatuh tempo, sisa pembayaran, riwayat pembayaran, dan tombol **Cetak**.

### 5.3 Membayar tagihan

![Detail tagihan & form pembayaran](screenshots/20-portal-tagihan-bayar.jpg)

1. Buka detail tagihan yang belum lunas.
2. Pilih salah satu cara:
   - **QRIS** — scan QR yang tampil memakai aplikasi bank/e-wallet yang mendukung QRIS; nominal sudah terisi otomatis sebesar **sisa tagihan**. Simpan bukti transaksi.
   - **Transfer bank** — transfer tepat sebesar sisa tagihan ke salah satu rekening resmi yang tertera (salin nomor rekening dengan tombol **Salin**).
3. Pada bagian **Kirim bukti pembayaran**: pilih metode (QRIS/Transfer), unggah bukti (JPG/PNG/PDF, maks. 5 MB), tambahkan catatan opsional → klik **Saya sudah bayar - kirim bukti**.
4. Status tagihan tetap belum lunas sampai pengelola memverifikasi. Anda hanya dapat mengirim satu bukti dalam satu waktu.
5. Jika bukti **ditolak**, alasan tampil di kartu pembayaran; unggah ulang bukti yang benar.
6. Pantau riwayat di menu **Pembayaran** (status, tanggal kirim, tanggal verifikasi, dan alasan penolakan).

![Riwayat pembayaran](screenshots/21-portal-riwayat.jpg)

> Hanya bayar ke QRIS/rekening resmi yang tercantum di halaman ini. Bila ada tautan yang mencurigakan, hubungi pengelola terlebih dahulu.

### 5.4 Mengajukan perpanjangan sewa

![Perpanjangan sewa di portal penghuni](screenshots/28-portal-perpanjangan.jpg)

1. Buka menu **Perpanjangan** di sidebar portal (`/portal/perpanjangan`).
2. Pada kartu **Kontrak aktif**, periksa periode dan biaya sewa. Bila tanggal berakhir belum ditentukan atau masih ada pengajuan yang menunggu, formulir tidak ditampilkan.
3. Pada **Ajukan perpanjangan**, pilih kontrak (bila lebih dari satu), isi durasi **1–24 siklus** (bulan/tahun sesuai kontrak), catatan opsional, lalu periksa **estimasi total sewa** → klik **Kirim pengajuan perpanjangan**.
4. Pengajuan berstatus **Menunggu keputusan** dan muncul di **Riwayat pengajuan**. Pengelola akan meninjau pengajuan Anda.
5. Setelah disetujui, kontrak diperpanjang dan tagihan periode baru muncul di menu **Tagihan**; bila ditolak, alasan pengelola tampil di riwayat dan Anda dapat mengajukan kembali.

### 5.5 Mengunduh kuitansi pembayaran

- Pada detail tagihan atau menu **Pembayaran**, setiap pembayaran berstatus **Terverifikasi** memiliki tombol/tautan **Kuitansi**.
- Klik untuk membuka kuitansi PDF resmi (nomor kuitansi, nominal, terbilang, metode, tanggal bayar, dan verifikator). Simpan atau cetak sebagai bukti pembayaran.

### 5.6 Melaporkan kerusakan

![Form dan riwayat laporan kerusakan di portal](screenshots/34-portal-lapor-kerusakan.jpg)

1. Buka menu **Lapor Kerusakan** (`/portal/laporan`).
2. Pada **Buat laporan baru**, pilih unit/kontrak (bila lebih dari satu), isi **Judul** dan **Deskripsi kerusakan**, dan unggah **Foto** opsional (JPG/PNG/WEBP maks. 4 MB).
3. Klik **Kirim laporan kerusakan**. Pengelola menerima notifikasi dan laporan tampil di **Riwayat laporan** dengan status **Baru**.
4. Pantau status (**Diproses**, **Selesai**, atau **Ditolak**) beserta catatan pengelola dan petugas yang menangani. Anda juga menerima notifikasi saat status berubah.

### 5.7 Membaca pengumuman

![Daftar pengumuman di portal penghuni](screenshots/36-portal-pengumuman.jpg)

- Buka menu **Pengumuman** (`/portal/pengumuman`) untuk melihat seluruh pengumuman dari pengelola properti Anda, atau lihat kartu **Pengumuman** di dashboard portal untuk 3 pengumuman terbaru.
- Pengumuman baru juga dikirim sebagai notifikasi (email, lonceng in-app, dan Web Push bila kategori **Pengumuman & informasi properti** aktif di Profil).

### 5.8 Membayar tagihan dengan rencana cicilan

![Tagihan dengan rencana cicilan di portal penghuni](screenshots/20-portal-tagihan-bayar.jpg)

1. Buka tagihan yang memiliki kartu **Rencana cicilan**. Tabel menampilkan tiap cicilan (nominal, sisa, jatuh tempo, status).
2. Pilih cicilan yang ingin dibayar: klik **Bayar** pada baris cicilan (atau cicilan pertama yang belum lunas sudah dipilih otomatis). Cicilan terpilih ditandai **Dipilih**.
3. Nominal QRIS dinamis dan instruksi transfer mengikuti **sisa cicilan terpilih** (bukan total tagihan). Selesaikan pembayaran lalu unggah bukti seperti biasa.
4. Status cicilan berubah menjadi **Menunggu verifikasi** setelah bukti dikirim; cicilan lain yang belum dibayar tetap dapat dibayar lebih dulu. Setelah pengelola memverifikasi, cicilan menjadi **Lunas**; tagihan utama menjadi **Lunas** bila semua cicilan sudah terverifikasi.
5. Bila pembayaran cicilan ditolak, alasan tampil di riwayat dan cicilan tersebut dapat dibayar ulang.

### 5.9 Mengunduh dokumen PDF (tagihan & kontrak)

- Pada detail tagihan portal, klik **Unduh PDF** untuk mendapatkan invoice/tagihan resmi (rincian biaya sewa, denda, total, pembayaran, cicilan, dan rekening pembayaran).
- Pada kartu **Kontrak sewa** di dashboard portal, klik **Unduh kontrak PDF** untuk mendapatkan Surat Perjanjian Sewa antara Pengelola dan Anda (memuat data properti/unit, jangka waktu, harga sewa, deposit, dan pasal-pasal perjanjian).
- Dokumen PDF juga dapat diunduh pengelola dari detail tagihan (**Unduh PDF**) dan detail kontrak (**Kontrak PDF**).

---

## 6. Panduan Pengunjung (Tanpa Akun)

### 6.1 Mencari properti

![Katalog properti](screenshots/02-cari-properti.jpg)

1. Buka `/properti` (atau **Cari Properti** di beranda).
2. Gunakan filter kata kunci, jenis, kota, dan harga maksimum → **Cari**.
3. Klik kartu properti untuk melihat detail: galeri, fasilitas, unit & harga, status ketersediaan, informasi DP, rekening, peta, dan tombol **Tanya via WhatsApp**.
4. Punya pertanyaan? Isi form **Tertarik atau ingin survei?** di bagian bawah halaman detail; pengelola akan menindaklanjuti.

![Unit & harga properti](screenshots/03b-detail-unit.jpg)

### 6.2 Booking & membayar DP

![Halaman status & pembayaran DP booking](screenshots/04-booking-dp.jpg)

1. Pada unit yang berstatus **Tersedia**, klik **Booking unit ini**.
2. Isi form booking: nama lengkap, email, nomor WhatsApp, tanggal mulai sewa, durasi (dalam satuan bulan/tahun sesuai siklus unit), catatan opsional → kirim.
   - Unit tidak tersedia, tanggal bentrok, atau properti menonaktifkan booking akan ditolak dengan pesan yang jelas.
3. Anda diarahkan ke halaman `/booking/{token}` (simpan tautannya — ini kunci akses booking tanpa akun). Halaman menampilkan kode booking, rincian biaya, **batas waktu pembayaran DP** (hitung mundur), nominal DP, serta sisa yang dibayar saat check-in.
4. Bayar DP sebelum batas waktu:
   - **QRIS dinamis** — scan QR; nominal DP terisi otomatis; atau
   - **Transfer bank** — ke rekening resmi properti.
5. Unggah bukti pembayaran DP pada bagian **Kirim bukti pembayaran DP**: pilih metode (QRIS/Transfer), unggah file (JPG/PNG/PDF, maks. 5 MB), tambahkan catatan → klik **Saya sudah bayar - kirim bukti**. Status berubah menjadi **Menunggu verifikasi**; slot tetap dipegang sampai staf memutuskan.
6. Staf akan **memverifikasi** (status **Terkonfirmasi**, Anda menerima email) atau **menolak** (status **Ditolak** beserta alasan).
7. Jika **batas waktu habis** sebelum bukti dikirim, booking otomatis **Kedaluwarsa** dan slot dilepas. Selama masih `Menunggu pembayaran`, Anda dapat menekan **Batalkan booking**.
8. Saat hari check-in tiba, staf mencatat **check-in**: booking menjadi **Dikonversi** menjadi kontrak sewa, tagihan periode pertama terbit, dan DP Anda otomatis mengurangi tagihan tersebut. Sisa tagihan dapat dibayar lewat portal penghuni.

---

## 7. Arti Status

**Booking**

| Status | Arti |
| --- | --- |
| `pending_payment` (Menunggu pembayaran) | Slot ditahan sementara; tamu belum mengirim bukti DP |
| `waiting_verification` (Menunggu verifikasi) | Bukti DP sudah dikirim, menunggu pemeriksaan staf |
| `confirmed` (Terkonfirmasi) | DP terverifikasi; siap check-in pada tanggal mulai |
| `rejected` (Ditolak) | DP ditolak staf; slot dilepas |
| `expired` (Kedaluwarsa) | Batas waktu pembayaran terlewati |
| `cancelled` (Dibatalkan) | Dibatalkan tamu atau staf |
| `converted` (Dikonversi) | Sudah check-in dan menjadi kontrak sewa |

**Tagihan**

| Status | Arti |
| --- | --- |
| `unpaid` (Belum bayar) | Belum ada pembayaran terverifikasi |
| `partial` (Sebagian) | Sudah ada pembayaran terverifikasi sebagian |
| `paid` (Lunas) | Sisa tagihan Rp 0 |
| `cancelled` (Dibatalkan) | Tagihan dibatalkan dan tidak ditagihkan |
| *Terlambat* | Penanda turunan bila `due_date < hari ini` dan belum lunas |

**Pembayaran**

| Status | Arti |
| --- | --- |
| `pending` (Menunggu verifikasi) | Bukti sudah diunggah, belum diperiksa |
| `verified` (Terverifikasi) | Disetujui staf dan dihitung sebagai pemasukan |
| `rejected` (Ditolak) | Tidak disetujui; alasan ditampilkan ke pembayar |

**Unit & kontrak**

| Objek | Status |
| --- | --- |
| Unit (operasional) | `active` (aktif) · `maintenance` (perbaikan) · `inactive` (nonaktif) |
| Unit (hunian, otomatis) | Tersedia · Terisi (kontrak aktif hari ini) · Terisi s.d. tanggal (booking terkonfirmasi) |
| Kontrak | `active` · `ended` (diakhiri) · `cancelled` |

---

## 8. Rutinitas Operasional

**Harian**
- Periksa **lonceng notifikasi** di header (dan halaman `/notifikasi`) untuk booking baru, bukti pembayaran/DP menunggu verifikasi, serta pesan prospek baru.
- Periksa dashboard: pembayaran menunggu verifikasi & booking menunggu verifikasi DP.
- Verifikasi/tolak bukti pembayaran setelah dicek ke mutasi rekening/riwayat QRIS.
- Catat pengeluaran yang terjadi hari ini.

**Saat ada booking baru**
- Pantau daftar Booking; hubungi tamu via WhatsApp bila perlu.
- Lakukan check-in/konversi pada tanggal mulai sewa setelah tamu datang.

**Berkala (otomatis via scheduler)**
- Hold booking kedaluwarsa (`bookings:expire` tiap 5 menit).
- Generate tagihan periode berikutnya (`invoices:generate` harian 01:00).
- Denda keterlambatan pada tagihan lewat jatuh tempo + masa tenggang (`fees:apply` harian 01:30).
- Pengingat tagihan H-3, H, dan overdue (`reminders:send` harian 08:00).
- Antrean email diproses (`queue:work --stop-when-empty` tiap menit).

**Bulanan**
- Tinjau laporan **Keuangan** (pemasukan, pengeluaran, laba-rugi, piutang & umur tunggakan) dan ekspor CSV/XLSX/PDF untuk arsip.
- Tinjau **Hunian & Booking**; tinjau **Audit Staf** (owner) bila perlu.
- Cadangkan database dan folder `storage/app` (lihat [`DEPLOY_CPANEL.md`](DEPLOY_CPANEL.md)).

---

## 9. FAQ & Pemecahan Masalah Operasional

| Pertanyaan / kendala | Jawaban |
| --- | --- |
| Tamu lupa tautan halaman booking | Minta kode booking/nama/email; cari di menu **Booking**, lalu buka **Halaman tamu** dari kartu booking. |
| Tombol check-in tidak muncul | Hanya untuk booking `confirmed` dan tanggal mulai sudah tiba (`start_date <= hari ini`). Pastikan DP sudah diverifikasi. |
| Metode QRIS tidak muncul di halaman bayar | QRIS properti belum ada atau nonaktif. Owner perlu mengisi QRIS di menu **QRIS** dan mengaktifkannya; sementara gunakan transfer bank. |
| Bukti transfer sudah dikirim tapi status belum lunas | Status tetap belum lunas sampai staf menekan **Verifikasi** di menu **Pembayaran**/detail tagihan. |
| Penghuni tidak bisa upload bukti | Masih ada pembayaran `pending` untuk tagihan tersebut, atau tagihan sudah lunas/dibatalkan. Tunggu keputusan staf atau periksa detail tagihan. |
| QRIS ditolak saat disimpan | Payload tidak lengkap/CRC salah. Salin ulang payload resmi secara utuh atau unggah gambar QRIS; pastikan QRIS milik merchant sendiri. |
| QRIS dinamis tidak bisa discan di dompet tertentu | Uji dengan nominal kecil dan coba dompet/bank lain; modifikasi payload statis bergantung pada penerbit. Gunakan transfer bank sebagai cadangan. |
| Tautan undangan kedaluwarsa | Owner membuka **Staf** (atau **Penghuni**) → **Kirim ulang undangan**; tautan baru berlaku 7 hari. |
| Kata sandi lupa | Buka `/masuk` → **Lupa kata sandi?** → masukkan email → ikuti tautan di email (berlaku 60 menit, sekali pakai). Bila email tidak masuk, periksa Spam atau minta admin memeriksa mailer/log. Akun yang belum aktif harus diundang ulang oleh owner. |
| Tautan reset kata sandi kedaluwarsa / sudah dipakai | Buka `/lupa-sandi` lagi untuk meminta tautan baru; tautan lama otomatis tidak berlaku setelah tautan baru dibuat. |
| Email reset/pengingat tidak masuk (lokal) | Dengan `MAIL_MAILER=log` email tidak dikirim nyata; buka `storage/logs/laravel.log` untuk melihat tautan. Di produksi atur SMTP di `.env`. |
| Ingin mengingatkan penghuni yang menunggak | Buka **Tagihan** → detail tagihan → **Ingatkan via WhatsApp** (atau tautan di daftar tagihan). Pesan sudah berisi rincian tagihan; kirim dari WhatsApp Anda. |
| Laporan tidak menampilkan angka keuangan | Akun staf membutuhkan izin `reports.finance` (preset Keuangan/Admin Properti); staf Operasional hanya melihat laporan dasar. |
| Foto properti tidak tampil setelah pindah host | Jalankan `php artisan storage:link` dan pastikan `APP_URL` sesuai domain. |
| Tagihan tidak bertambah otomatis | Pastikan Cron `php artisan schedule:run` berjalan tiap menit di server, atau klik **Generate tagihan** manual. |
| Notifikasi tidak muncul padahal ada booking/pembayaran baru | Notifikasi in-app hanya dikirim ke pengguna dengan izin terkait pada properti (owner selalu mendapat). Cek badge lonceng; bila perlu refresh halaman atau buka `/notifikasi`. |
| Tombol "Pasang aplikasi" tidak terlihat | Tombol hanya muncul saat browser mengirim `beforeinstallprompt` (Chrome/Edge, HTTPS/localhost) dan aplikasi belum terpasang. Di iOS gunakan Safari → Bagikan → Tambah ke Layar Utama. |
| Notifikasi browser tidak muncul | Pastikan tombol **Aktifkan notifikasi** di dropdown lonceng sudah diklik dan izin situs di browser = Allow, situs diakses via HTTPS/localhost. Bila status masih "Notifikasi browser aktif (saat app terbuka)", server belum mengisi kunci VAPID sehingga notifikasi hanya muncul saat aplikasi terbuka (polling ±45 detik). |
| Tombol hanya bertuliskan "Aktifkan notifikasi browser", bukan "termasuk saat app tertutup" | Kunci Web Push (VAPID) belum dikonfigurasi di server. Owner/admin menjalankan `php artisan webpush:vapid --write` lalu `php artisan config:clear` (lihat `docs/DEPLOY_CPANEL.md`). |
| Notifikasi push tidak masuk saat aplikasi/PWA tertutup | Pastikan status di dropdown lonceng adalah **"Notifikasi browser & push aktif"**, izin notifikasi browser/PWA di sistem operasi tidak diblokir, situs diakses via HTTPS, dan perangkat terhubung internet. Di iPhone/iPad, pasang PWA ke Layar Utama terlebih dahulu. Bila tetap gagal, admin memeriksa `storage/logs/laravel.log` (kegagalan layanan push dicatat) dan pastikan server bisa mengakses HTTPS ke layanan push browser. |
| Muncul halaman "Anda sedang offline" padahal internet normal | Muat ulang halaman; pastikan `public/sw.js` dan `public/offline.html` terunggah di server. Jika baru memperbarui halaman offline/ikon, naikkan `VERSION` di `public/sw.js`. |
| Tampilan mobile terasa melebar / tabel terpotong | Tabel lebar dapat digeser horizontal di dalam kartunya. Jika seluruh halaman melebar, lakukan hard refresh (Ctrl+F5) agar aset CSS terbaru termuat, lalu laporkan bila masih terjadi. |
| Pengajuan perpanjangan tidak bisa dikirim | Kontrak harus berstatus aktif dan memiliki tanggal berakhir; kontrak tanpa tanggal akhir tidak memerlukan perpanjangan. Pastikan juga tidak ada pengajuan lain yang masih menunggu keputusan. |
| Tombol Setujui perpanjangan gagal / muncul pesan bentrok | Unit sudah dibooking atau dikontrak pihak lain pada periode perpanjangan. Tolak pengajuan atau selesaikan bentrok jadwal terlebih dahulu. |
| Kuitansi tidak muncul untuk suatu pembayaran | Kuitansi hanya tersedia untuk pembayaran berstatus **Terverifikasi** (bukan pending/ditolak). Pastikan pembayaran sudah diverifikasi di menu Pembayaran. |
| Notifikasi uji tidak bisa diklik / perangkat tidak tampil | Pastikan tombol **Aktifkan notifikasi** di lonceng sudah dijalankan di perangkat tersebut dan VAPID sudah dikonfigurasi server. Hapus perangkat lama yang tidak terpakai lalu aktifkan ulang. |
| Informasi hukum / persetujuan data | Tautan **Kebijakan Privasi** dan **Syarat & Ketentuan** tersedia di footer website dan pada form pertanyaan/booking. |
| Denda keterlambatan tidak muncul di tagihan | Pastikan properti memiliki **Jenis denda** selain "Tanpa denda", tagihan belum lunas/dibatalkan, dan tanggal sudah melewati jatuh tempo + masa tenggang. Jalankan `php artisan fees:apply` atau tunggu scheduler 01:30. Denda hanya dikenakan sekali per tagihan. |
| Tombol "Selesaikan deposit" tidak tampil | Kontrak harus sudah berakhir, memiliki deposit > 0, belum diselesaikan, dan Anda memiliki izin `tenancies.manage` pada properti tersebut. |
| Laporan kerusakan / pengumuman tidak terlihat oleh staf | Pastikan staf memiliki izin `maintenance.manage` (laporan kerusakan) atau `tenants.manage` (pengumuman) pada properti terkait. |
| Penghuni tidak menerima pengumuman | Pengumuman hanya dikirim ke penghuni dengan kontrak **aktif** di properti yang dipilih; periksa email penghuni dan status kontrak. |
| Kode 2FA ditolak padahal benar | Pastikan jam di ponsel akurat (sinkron otomatis) dan kode belum pernah dipakai pada 30 detik yang sama. Bila ponsel hilang, gunakan kode pemulihan; bila kode pemulihan habis, minta pemilik server mereset 2FA di database. |
| Impor gagal seluruhnya / kolom wajib tidak ditemukan | Pastikan baris pertama berisi nama kolom persis seperti template (mis. `properti`, `nama_unit`, `harga` untuk Unit) dan properti yang dirujuk sudah ada. Unduh ulang template bila ragu. |
| Sebagian baris impor dilewati | Lihat tabel **Rincian baris yang dilewati**; penyebab umum: properti/unit tidak ditemukan, nama unit/email duplikat, harga 0/kosong, tanggal tidak valid, atau kontrak bentrok dengan kontrak aktif lain pada unit yang sama. |
| Impor kontrak tidak membuat tagihan | Tagihan pertama hanya dibuat untuk kontrak berstatus `active`; kontrak `ended` hanya dicatat riwayatnya. |
| Tombol "Buat rencana cicilan" tidak tampil / rencana tidak bisa dihapus | Rencana hanya untuk tagihan belum lunas yang belum memiliki rencana. Rencana tidak dapat dihapus bila sudah ada pembayaran pending/terverifikasi pada salah satu cicilan. |
| Mutasi bank tidak cocok otomatis | Pastikan nominal mutasi **sama persis** dengan sisa tagihan/cicilan dan properti sesuai. Bila ada beberapa kandidat, tambahkan nomor tagihan/nama penghuni di kolom `keterangan` atau catat pembayaran manual lalu tandai mutasi diabaikan. |
| Mutasi dianggap duplikat saat impor | Kombinasi tanggal, nominal, keterangan, referensi, dan properti yang sama sudah pernah diimpor. Ubah referensi/keterangan bila memang transaksi berbeda. |
| Tombol "Keluarkan" sesi tidak berfungsi | Pastikan server memakai `SESSION_DRIVER=database`. Sesi saat ini memang tidak dapat dikeluarkan dari daftar; gunakan tombol **Keluar**. |
| Impor pembayaran/saldo awal banyak yang dilewati | Pastikan `nomor_tagihan` ada di menu Tagihan dan milik properti yang ditulis; nominal tidak melebihi sisa tagihan/cicilan; tagihan belum lunas/dibatalkan dan tidak memiliki pembayaran pending. Untuk tagihan bercicilan isi `cicilan_ke` bila ingin memilih cicilan tertentu. |
| Halaman Log Aktivitas tidak bisa dibuka staf | Memang khusus owner. Staf yang membuka `/manage/log-aktivitas` diarahkan kembali ke dashboard. |
| Kalender tidak menampilkan unit yang dicari | Periksa filter **Properti** dan **Bulan**; pastikan Anda memiliki izin pada properti tersebut. Booking berstatus ditolak/kedaluwarsa/dibatalkan/dikonversi tidak ditampilkan, dan kontrak nonaktif juga tidak. |
| PDF tagihan/kontrak gagal diunduh | Pastikan ekstensi PHP `dom`, `mbstring`, dan `gd` aktif (kebutuhan aplikasi). Staf operasional tidak dapat mengunduh PDF tagihan (memerlukan izin keuangan), tetapi dapat mengunduh kontrak PDF. |
| Tidak bisa menambah properti/unit padahal data belum banyak | Periksa batas paket di menu **Langganan** (Starter 2 properti/25 unit, Pro 10/200, Bisnis 50/1.000). Minta admin platform menaikkan paket bila perlu. |
| Menu pengelola tiba-tiba mengarah ke halaman Langganan | Masa uji coba/langganan organisasi sudah berakhir atau ditangguhkan. Pilih paket dan konfirmasi ke admin platform untuk aktivasi. |
| Staf mendapat 403 saat organisasi kedaluwarsa | Staf mengikuti status langganan organisasi; owner perlu memperpanjang langganan terlebih dahulu. |
| Tidak bisa mengubah nama situs / WhatsApp utama dari Pengaturan | Identitas situs adalah pengaturan tingkat platform; hubungi admin platform atau buka `/platform/pengaturan` sebagai admin platform. |

---

## 10. SaaS, Langganan, dan Admin Platform

### 10.1 Mendaftar organisasi baru (owner)

![Halaman pendaftaran](screenshots/51-daftar.jpg)

1. Buka `/daftar` (tautan juga tersedia di halaman masuk, footer publik, dan halaman `/harga`).
2. Pilih paket (**Starter**, **Pro**, atau **Bisnis**) — lihat perbandingan di [`/harga`](screenshots/50-harga.jpg).
3. Isi nama bisnis/organisasi, nama lengkap, email, dan kata sandi (minimal 8 karakter) → klik **Daftar & mulai uji coba 14 hari**.
4. Organisasi baru dibuat dengan status **Masa uji coba** selama 14 hari dan Anda langsung masuk sebagai owner. Data organisasi Anda terisolasi dari organisasi lain.

### 10.2 Mengelola langganan (owner)

![Halaman langganan](screenshots/54-langganan.jpg)

1. Buka menu **Langganan** di sidebar owner (`/manage/langganan`). Kartu **Status organisasi** menampilkan paket, status, tanggal berakhir, dan sisa hari; kartu **Pemakaian paket** menampilkan jumlah properti & unit terhadap batas.
2. Pada **Pilih paket**, klik tombol paket yang diinginkan (**Pilih paket ini** / **Perpanjang paket ini**) untuk mencatat permintaan aktivasi ke admin platform.
3. Klik **Konfirmasi via WhatsApp** untuk menghubungi admin platform dan menyelesaikan pembayaran. Setelah dikonfirmasi, admin platform mengaktifkan paket dan status berubah menjadi **Aktif**.
4. Bila langganan kedaluwarsa/ditangguhkan, owner otomatis diarahkan ke halaman ini saat membuka menu pengelola sampai langganan diperpanjang.

### 10.3 Admin platform: organisasi, pengaturan situs, dan artikel SEO

![Dashboard admin platform](screenshots/52-platform-organisasi.jpg)

1. Masuk dengan akun admin platform (demo: `platform@herakos.test` / `password`; produksi: buat via `php artisan platform:admin email@domain --name="Nama"`). Anda diarahkan ke `/platform`.
2. **Organisasi & Langganan**: lihat ringkasan (total/aktif/trial/kedaluwarsa/ditangguhkan/permintaan paket) dan daftar organisasi beserta owner, paket, status, pemakaian, dan permintaan paket. Klik **Kelola** untuk mengubah paket, status (`trial`/`active`/`expired`/`suspended`), tanggal uji coba/berakhir, catatan internal, dan menandai permintaan paket sudah dipenuhi. Tombol **Aktifkan 30 hari** memperpanjang paket aktif satu bulan.
3. **Pengaturan Situs** (`/platform/pengaturan`): ubah nama situs, tagline, deskripsi, nomor WhatsApp utama, alamat, dan catatan footer yang tampil di website publik & email.
4. **Artikel SEO** (`/platform/artikel`): klik **Tulis artikel**, isi judul, kategori, ringkasan, isi (Markdown: `## sub-judul`, `- daftar`, `**tebal**`, `[tautan](https://...)`), meta title/description, sampul, centang **Terbitkan artikel** dan tanggal terbit → **Simpan artikel**. Artikel terbit otomatis tampil di `/artikel`, `/artikel/{slug}`, sitemap, dan artikel terkait.

> Tips SEO: Gunakan kata kunci yang dicari calon penghuni/pemilik (mis. "harga sewa kos", "perjanjian sewa", "tunggakan kos"), tulis meta description 120–160 karakter, dan unggah sampul 1200×675 px.
