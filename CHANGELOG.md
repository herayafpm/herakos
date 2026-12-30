# Changelog

Semua perubahan penting pada Herakos dicatat di berkas ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan proyek ini menggunakan [Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

_(Belum ada perubahan setelah v1.0.0.)_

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
- **Dokumentasi open source**: `README.md` bergaya open source, `docs/FITUR.md`, `docs/PANDUAN_PENGGUNAAN.md`, `docs/DEPLOY_CPANEL.md`, `docs/RENCANA.md`, `CONTRIBUTING.md`, 22+ tangkapan layar di `docs/screenshots/`, issue/PR template, dan CI GitHub Actions.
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
